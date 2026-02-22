<?php

namespace ApprovalEngine\Console;

use ApprovalEngine\Contracts\HrmResolverInterface;
use ApprovalEngine\Models\ApprovalEscalation;
use ApprovalEngine\Models\ApprovalPolicyStep;
use ApprovalEngine\Models\ApprovalRequest;
use ApprovalEngine\Models\ApprovalRequestApprover;
use ApprovalEngine\Models\ApprovalRequestStep;
use Illuminate\Console\Command;

class ProcessSlaEscalationsCommand extends Command
{
    protected $signature = 'approval:process-sla
                            {--dry-run : Show what would be escalated without making changes}';

    protected $description = 'Check approval request steps for SLA breaches and create escalations';

    public function handle(HrmResolverInterface $hrmResolver): int
    {
        $dryRun = $this->option('dry-run');

        $overdueSteps = ApprovalRequestStep::query()
            ->join('approval_requests', 'approval_request_steps.request_id', '=', 'approval_requests.id')
            ->where('approval_requests.status', ApprovalRequest::STATUS_PENDING)
            ->where('approval_request_steps.status', ApprovalRequestStep::STATUS_PENDING)
            ->whereNotNull('approval_request_steps.due_at')
            ->where('approval_request_steps.due_at', '<', now())
            ->select('approval_request_steps.*')
            ->get();

        $count = 0;

        foreach ($overdueSteps as $step) {
            // Check if already escalated
            $exists = ApprovalEscalation::where('request_id', $step->request_id)
                ->where('step_order', $step->step_order)
                ->exists();

            if ($exists) {
                continue;
            }

            // Load the policy step to get escalation config
            $request = ApprovalRequest::with('policy.steps')->find($step->request_id);
            if (! $request) {
                continue;
            }

            $policyStep = $request->policy->steps->firstWhere('step_order', $step->step_order);
            if (! $policyStep) {
                continue;
            }

            // If escalation_after_hours is set, check if enough time has passed beyond due_at
            if ($policyStep->escalation_after_hours) {
                $escalateAt = $step->due_at->copy()->addHours($policyStep->escalation_after_hours);
                if (now()->lt($escalateAt)) {
                    continue; // Not yet time to escalate
                }
            }

            $targetType = $policyStep->escalation_target_type ?? 'NONE';
            $targetCode = $policyStep->escalation_target_code;
            $escalatedTo = $targetType !== 'NONE' && $targetCode
                ? "{$targetType}:{$targetCode}"
                : null;

            if ($dryRun) {
                $this->info("Would escalate: Request #{$step->request_id} Step #{$step->step_order} (due: {$step->due_at}) → {$escalatedTo}");
                $count++;
                continue;
            }

            // Create escalation record
            ApprovalEscalation::create([
                'request_id' => $step->request_id,
                'step_order' => $step->step_order,
                'escalation_type' => 'SLA',
                'escalated_to' => $escalatedTo,
            ]);

            // Resolve escalation target and add new approvers
            if ($targetType === 'ROLE' && $targetCode) {
                $newUserIds = $hrmResolver->resolveUsersByRole($targetCode);
                $this->addEscalationApprovers($step, $newUserIds);
                $this->info("Escalated: Request #{$step->request_id} Step #{$step->step_order} → ROLE:{$targetCode} (added " . count($newUserIds) . ' approver(s))');
            } elseif ($targetType === 'POLICY' && $targetCode) {
                // Log the escalation — re-routing to another policy is a future enhancement
                $this->info("Escalated: Request #{$step->request_id} Step #{$step->step_order} → POLICY:{$targetCode} (logged, re-routing not yet implemented)");
            } else {
                $this->info("SLA breach recorded: Request #{$step->request_id} Step #{$step->step_order} (no escalation target configured)");
            }

            $count++;
        }

        $this->info($dryRun ? "Would create {$count} escalation(s)." : "Processed {$count} escalation(s).");

        return self::SUCCESS;
    }

    /**
     * Add escalation approvers to the request step (skip if already an approver).
     */
    protected function addEscalationApprovers(ApprovalRequestStep $step, array $userIds): void
    {
        $existingUserIds = ApprovalRequestApprover::where('request_step_id', $step->id)
            ->pluck('approver_user_id')
            ->toArray();

        foreach ($userIds as $userId) {
            if (in_array($userId, $existingUserIds)) {
                continue;
            }

            ApprovalRequestApprover::create([
                'request_step_id' => $step->id,
                'approver_user_id' => $userId,
                'status' => ApprovalRequestApprover::STATUS_PENDING,
            ]);
        }
    }
}
