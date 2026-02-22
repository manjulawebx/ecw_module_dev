<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalPolicyStepTarget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PolicyStepTargetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalPolicyStepTarget::query()->with('step.policy');

        if ($request->filled('step_id')) {
            $query->where('step_id', $request->step_id);
        }
        if ($request->filled('policy_id')) {
            $query->whereHas('step', fn ($q) => $q->where('policy_id', $request->policy_id));
        }

        $targets = $query->orderBy('step_id')->get();

        return response()->json(['data' => $targets]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'step_id' => 'required|exists:approval_policy_steps,id',
            'target_type' => 'required|string|in:ROLE,USER,DEPARTMENT',
            'target_code' => 'required|string|max:64',
        ]);

        $target = ApprovalPolicyStepTarget::create($validated);

        return response()->json(['data' => $target->load('step.policy')], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $target = ApprovalPolicyStepTarget::findOrFail($id);

        $validated = $request->validate([
            'target_type' => 'sometimes|string|in:ROLE,USER,DEPARTMENT',
            'target_code' => 'sometimes|string|max:64',
        ]);

        $target->update($validated);

        return response()->json(['data' => $target->fresh('step.policy')]);
    }

    public function destroy(int $id): JsonResponse
    {
        $target = ApprovalPolicyStepTarget::findOrFail($id);
        $target->delete();

        return response()->json(['message' => 'Target deleted']);
    }
}
