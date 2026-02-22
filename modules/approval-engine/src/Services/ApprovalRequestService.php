<?php

namespace ApprovalEngine\Services;

use ApprovalEngine\Contracts\HrmResolverInterface;
use ApprovalEngine\Models\ApprovalAction;
use ApprovalEngine\Models\ApprovalDelegation;
use ApprovalEngine\Models\ApprovalPolicy;
use ApprovalEngine\Models\ApprovalRequest;
use ApprovalEngine\Models\ApprovalRequestApprover;
use ApprovalEngine\Models\ApprovalRequestStep;
use Illuminate\Support\Facades\DB;

class ApprovalRequestService
{
    public function __construct(
        protected PolicyResolutionService $policyResolver,
        protected HrmResolverInterface $hrmResolver
    ) {}

    public function createRequest(
        string $module,
        string $documentType,
        int $documentId,
        array $payload,
        int $requestedByUserId
    ): ApprovalRequest {
        $policy = $this->policyResolver->resolvePolicy($module, $documentType, $payload);

        if (! $policy) {
            $hint = $this->hintNoMatchingPolicy($module, $documentType, $payload);
            throw new \InvalidArgumentException(
                "No matching approval policy for module={$module}, document_type={$documentType}. {$hint}"
            );
        }

        $documentHash = $this->computeDocumentHash($module, $documentType, $payload);

        return DB::transaction(function () use (
            $module,
            $documentType,
            $documentId,
            $payload,
            $requestedByUserId,
            $policy,
            $documentHash
        ) {
            $version = 1;
            $existing = ApprovalRequest::where('module', $module)
                ->where('document_type', $documentType)
                ->where('document_id', $documentId)
                ->where('status', ApprovalRequest::STATUS_PENDING)
                ->first();

            if ($existing) {
                if ($existing->document_hash && $existing->document_hash === $documentHash) {
                    return $existing;
                }
                $existing->update(['status' => ApprovalRequest::STATUS_CANCELLED]);
                $version = $existing->version + 1;
            }

            $request = ApprovalRequest::create([
                'module' => $module,
                'document_type' => $documentType,
                'document_id' => $documentId,
                'policy_id' => $policy->id,
                'status' => ApprovalRequest::STATUS_PENDING,
                'current_step_order' => 1,
                'version' => $version,
                'document_hash' => $documentHash,
                'requested_by' => $requestedByUserId,
                'requested_at' => now(),
            ]);

            $policy->load('steps.targets');

            foreach ($policy->steps as $policyStep) {
                $dueAt = $policyStep->sla_hours
                    ? now()->addHours($policyStep->sla_hours)
                    : null;

                $requestStep = ApprovalRequestStep::create([
                    'request_id' => $request->id,
                    'step_order' => $policyStep->step_order,
                    'step_name' => $policyStep->step_name,
                    'logic_type' => $policyStep->logic_type,
                    'required_count' => $policyStep->required_count,
                    'status' => ApprovalRequestStep::STATUS_PENDING,
                    'due_at' => $dueAt,
                ]);

                $userIds = $this->resolveTargetsToUserIds($policyStep->targets);

                foreach (array_unique($userIds) as $userId) {
                    ApprovalRequestApprover::create([
                        'request_step_id' => $requestStep->id,
                        'approver_user_id' => $userId,
                        'status' => ApprovalRequestApprover::STATUS_PENDING,
                    ]);
                }
            }

            return $request->fresh(['requestSteps.approvers']);
        });
    }

    public function approve(int $requestId, int $actorUserId, ?string $comment = null): ApprovalRequest
    {
        return $this->performAction($requestId, $actorUserId, ApprovalAction::ACTION_APPROVE, $comment);
    }

    public function reject(int $requestId, int $actorUserId, ?string $comment = null): ApprovalRequest
    {
        return $this->performAction($requestId, $actorUserId, ApprovalAction::ACTION_REJECT, $comment);
    }

    protected function performAction(int $requestId, int $actorUserId, string $action, ?string $comment): ApprovalRequest
    {
        $request = ApprovalRequest::with(['requestSteps.approvers', 'policy.steps'])->findOrFail($requestId);

        if (! $request->isPending()) {
            throw new \InvalidArgumentException("Request {$requestId} is not pending");
        }

        $currentStep = $request->requestSteps->firstWhere('step_order', $request->current_step_order);

        if (! $currentStep) {
            throw new \InvalidArgumentException("No current step for request {$requestId}");
        }

        // First, try to find if the actor is a direct approver
        $approver = $currentStep->approvers->firstWhere('approver_user_id', $actorUserId);
        $isDelegated = false;
        $actedByDelegateUserId = null;

        // If not a direct approver, check if the actor is a delegate for any pending approver
        if (! $approver) {
            $approver = $this->findApproverByDelegation($currentStep, $actorUserId);
            if ($approver) {
                $isDelegated = true;
                // Store the delegate who is performing the action (actorUserId)
                // approver_user_id already contains the original approver
                $actedByDelegateUserId = $actorUserId;
            }
        }

        if (! $approver) {
            throw new \InvalidArgumentException("User {$actorUserId} is not an approver for this step");
        }

        if ($approver->status !== ApprovalRequestApprover::STATUS_PENDING) {
            $originalApprover = $approver->approver_user_id;
            $actedBy = $isDelegated 
                ? "This step (approver user {$originalApprover}) was already acted on by delegate user {$actedByDelegateUserId}" 
                : "User {$actorUserId}";
            throw new \InvalidArgumentException("{$actedBy} has already acted on this step");
        }

        return DB::transaction(function () use ($request, $currentStep, $approver, $actorUserId, $action, $comment, $isDelegated, $actedByDelegateUserId) {
            $approver->update([
                'status' => $action === ApprovalAction::ACTION_APPROVE
                    ? ApprovalRequestApprover::STATUS_APPROVED
                    : ApprovalRequestApprover::STATUS_REJECTED,
                'acted_at' => now(),
                'is_delegated' => $isDelegated,
                'delegate_user_id' => $actedByDelegateUserId,  // The delegate who performed the action
            ]);

            ApprovalAction::create([
                'request_id' => $request->id,
                'step_id' => $currentStep->id,
                'actor_user_id' => $actorUserId,
                'action' => $action,
                'comment' => $comment,
            ]);

            if ($action === ApprovalAction::ACTION_REJECT) {
                $policyStep = $request->policy->steps->firstWhere('step_order', $currentStep->step_order);
                if ($policyStep?->allow_reject_stop ?? true) {
                    $request->update([
                        'status' => ApprovalRequest::STATUS_REJECTED,
                        'completed_at' => now(),
                    ]);
                    $currentStep->update(['status' => ApprovalRequestStep::STATUS_REJECTED]);

                    return $request->fresh();
                }
            }

            $stepComplete = $this->isStepComplete($currentStep);
            if ($stepComplete) {
                $currentStep->update([
                    'status' => ApprovalAction::ACTION_APPROVE ? ApprovalRequestStep::STATUS_APPROVED : ApprovalRequestStep::STATUS_REJECTED,
                    'completed_at' => now(),
                ]);

                if ($action === ApprovalAction::ACTION_APPROVE) {
                    $nextStepOrder = $request->policy->steps
                        ->where('step_order', '>', $request->current_step_order)
                        ->min('step_order');

                    if ($nextStepOrder === null) {
                        $request->update([
                            'status' => ApprovalRequest::STATUS_APPROVED,
                            'completed_at' => now(),
                        ]);
                    } else {
                        $request->update(['current_step_order' => $nextStepOrder]);
                    }
                }
            }

            return $request->fresh();
        });
    }

    protected function isStepComplete(ApprovalRequestStep $step): bool
    {
        $step->load('approvers');
        $policyStep = $step->request->policy->steps->firstWhere('step_order', $step->step_order);

        if ($policyStep->logic_type === 'ALL') {
            return $step->approvers->every(fn ($a) => $a->status === ApprovalRequestApprover::STATUS_APPROVED);
        }

        $requiredCount = $policyStep->required_count ?? 1;
        $approvedCount = $step->approvers->where('status', ApprovalRequestApprover::STATUS_APPROVED)->count();

        return $approvedCount >= $requiredCount;
    }

    /**
     * Find an approver record if the actor is a valid delegate for any pending approver on the step.
     */
    protected function findApproverByDelegation(ApprovalRequestStep $currentStep, int $actorUserId): ?ApprovalRequestApprover
    {
        $pendingApprovers = $currentStep->approvers->where('status', ApprovalRequestApprover::STATUS_PENDING);

        foreach ($pendingApprovers as $approver) {
            // Check if actorUserId is an active delegate for this approver
            $hasActiveDelegation = ApprovalDelegation::where('delegator_user_id', $approver->approver_user_id)
                ->where('delegate_user_id', $actorUserId)
                ->where('is_active', true)
                ->where('start_at', '<=', now())
                ->where('end_at', '>=', now())
                ->exists();

            if ($hasActiveDelegation) {
                return $approver;
            }
        }

        return null;
    }

    protected function resolveTargetsToUserIds($targets): array
    {
        $userIds = [];

        foreach ($targets as $target) {
            $ids = match ($target->target_type) {
                'USER' => $this->hrmResolver->resolveUser((int) $target->target_code) ? [(int) $target->target_code] : [],
                'ROLE' => $this->hrmResolver->resolveUsersByRole($target->target_code),
                'DEPARTMENT' => $this->hrmResolver->resolveUsersByDepartment($target->target_code),
                default => [],
            };
            $userIds = array_merge($userIds, $ids);
        }

        return array_filter($userIds);
    }

    protected function hintNoMatchingPolicy(string $module, string $documentType, array $payload): string
    {
        $any = ApprovalPolicy::where('module', $module)->where('document_type', $documentType)->first();
        if (! $any) {
            return 'No policy exists for this module/type. Create one in Approval Admin (Policies) and ensure it is Active.';
        }
        if (! $any->is_active) {
            return "Policy \"{$any->name}\" exists but is inactive. Activate it in Approval Admin.";
        }
        return "Policy \"{$any->name}\" exists but its conditions did not match the payload. Ensure payload includes the condition fields (e.g. amount, department_code, priority) with matching values.";
    }

    protected function computeDocumentHash(string $module, string $documentType, array $payload): string
    {
        $fields = \ApprovalEngine\Models\ApprovalHashFieldConfig::resolveFields($module, $documentType);

        $parts = [];
        foreach ($fields as $field) {
            $parts[] = ($payload[$field] ?? '');
        }

        return hash('sha256', implode('|', $parts));
    }
}
