<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalDelegation;
use ApprovalEngine\Models\ApprovalRequest;
use ApprovalEngine\Models\ApprovalRequestApprover;
use ApprovalEngine\Models\ApprovalRequestStep;
use ApprovalEngine\Services\ApprovalRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    public function __construct(
        protected ApprovalRequestService $approvalService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = ApprovalRequest::query()->with(['policy', 'requestSteps.approvers']);

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }
        if ($request->filled('document_id')) {
            $query->where('document_id', $request->document_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('requested_by')) {
            $query->where('requested_by', $request->requested_by);
        }
        if ($request->filled('approver_user_id')) {
            $userId = (int) $request->approver_user_id;

            // Find users who have delegated to this user (active delegations)
            $delegatorUserIds = ApprovalDelegation::where('delegate_user_id', $userId)
                ->where('is_active', true)
                ->where('start_at', '<=', now())
                ->where('end_at', '>=', now())
                ->pluck('delegator_user_id')
                ->toArray();

            // Include both direct approvals and delegated approvals
            $approverUserIds = array_unique(array_merge([$userId], $delegatorUserIds));

            $query->where('status', ApprovalRequest::STATUS_PENDING)
                ->whereHas('requestSteps', function ($q) use ($approverUserIds) {
                    $q->whereColumn('step_order', 'approval_requests.current_step_order')
                        ->where('status', ApprovalRequestStep::STATUS_PENDING)
                        ->whereHas('approvers', function ($aq) use ($approverUserIds) {
                            $aq->whereIn('approver_user_id', $approverUserIds)
                                ->where('status', ApprovalRequestApprover::STATUS_PENDING);
                        });
                });
        }

        $requests = $query->orderByDesc('requested_at')->get();

        return response()->json(['data' => $requests]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'module' => 'required|string|max:50',
            'document_type' => 'required|string|max:50',
            'document_id' => 'required|integer',
            'payload' => 'required|array',
            'requested_by' => 'required|integer',
        ]);

        try {
            $approvalRequest = $this->approvalService->createRequest(
                $validated['module'],
                $validated['document_type'],
                $validated['document_id'],
                $validated['payload'],
                $validated['requested_by']
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $approvalRequest->load('requestSteps.approvers')], 201);
    }

    public function show(int $id): JsonResponse
    {
        $approvalRequest = ApprovalRequest::with(['policy.steps.targets', 'requestSteps.approvers'])->findOrFail($id);

        return response()->json(['data' => $approvalRequest]);
    }

    public function history(int $id): JsonResponse
    {
        $approvalRequest = ApprovalRequest::with('actions')->findOrFail($id);

        return response()->json(['data' => $approvalRequest->actions]);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'comment' => 'nullable|string|max:1000',
        ]);

        try {
            $approvalRequest = $this->approvalService->approve(
                $id,
                $validated['user_id'],
                $validated['comment'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $approvalRequest->fresh(['requestSteps.approvers'])]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'comment' => 'nullable|string|max:1000',
        ]);

        try {
            $approvalRequest = $this->approvalService->reject(
                $id,
                $validated['user_id'],
                $validated['comment'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $approvalRequest->fresh(['requestSteps.approvers'])]);
    }
}
