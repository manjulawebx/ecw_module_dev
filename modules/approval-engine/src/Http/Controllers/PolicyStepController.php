<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalPolicyStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PolicyStepController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalPolicyStep::query()->with(['policy', 'targets']);

        if ($request->filled('policy_id')) {
            $query->where('policy_id', $request->policy_id);
        }

        $steps = $query->orderBy('policy_id')->orderBy('step_order')->get();

        return response()->json(['data' => $steps]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'policy_id' => 'required|exists:approval_policies,id',
            'step_order' => 'required|integer|min:1',
            'step_name' => 'required|string|max:120',
            'logic_type' => 'required|string|in:ALL,ANY',
            'required_count' => 'nullable|integer|min:1',
            'allow_reject_stop' => 'boolean',
            'sla_hours' => 'nullable|integer|min:0',
            'escalation_after_hours' => 'nullable|integer|min:0',
            'escalation_target_type' => 'nullable|string|in:NONE,ROLE,POLICY',
            'escalation_target_code' => 'nullable|string|max:64',
        ]);

        $step = ApprovalPolicyStep::create(array_merge($validated, [
            'allow_reject_stop' => $validated['allow_reject_stop'] ?? true,
        ]));

        return response()->json(['data' => $step->load(['policy', 'targets'])], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $step = ApprovalPolicyStep::findOrFail($id);

        $validated = $request->validate([
            'step_order' => 'sometimes|integer|min:1',
            'step_name' => 'sometimes|string|max:120',
            'logic_type' => 'sometimes|string|in:ALL,ANY',
            'required_count' => 'nullable|integer|min:1',
            'allow_reject_stop' => 'boolean',
            'sla_hours' => 'nullable|integer|min:0',
            'escalation_after_hours' => 'nullable|integer|min:0',
            'escalation_target_type' => 'nullable|string|in:NONE,ROLE,POLICY',
            'escalation_target_code' => 'nullable|string|max:64',
        ]);

        $step->update($validated);

        return response()->json(['data' => $step->fresh(['policy', 'targets'])]);
    }

    public function destroy(int $id): JsonResponse
    {
        $step = ApprovalPolicyStep::findOrFail($id);
        $step->delete();

        return response()->json(['message' => 'Step deleted']);
    }
}
