<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalPolicyCondition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PolicyConditionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalPolicyCondition::query()->with('policy');

        if ($request->filled('policy_id')) {
            $query->where('policy_id', $request->policy_id);
        }

        $conditions = $query->orderBy('policy_id')->orderBy('priority')->get();

        return response()->json(['data' => $conditions]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'policy_id' => 'required|exists:approval_policies,id',
            'field_name' => 'required|string|max:64',
            'operator' => 'required|string|in:=,!=,>,>=,<,<=,IN,BETWEEN',
            'value_from' => 'required|string|max:255',
            'value_to' => 'nullable|string|max:255',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ]);

        $condition = ApprovalPolicyCondition::create(array_merge($validated, [
            'priority' => $validated['priority'] ?? 100,
            'is_active' => $validated['is_active'] ?? true,
        ]));

        return response()->json(['data' => $condition->load('policy')], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $condition = ApprovalPolicyCondition::findOrFail($id);

        $validated = $request->validate([
            'field_name' => 'sometimes|string|max:64',
            'operator' => 'sometimes|string|in:=,!=,>,>=,<,<=,IN,BETWEEN',
            'value_from' => 'sometimes|string|max:255',
            'value_to' => 'nullable|string|max:255',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ]);

        $condition->update($validated);

        return response()->json(['data' => $condition->fresh('policy')]);
    }

    public function destroy(int $id): JsonResponse
    {
        $condition = ApprovalPolicyCondition::findOrFail($id);
        $condition->delete();

        return response()->json(['message' => 'Condition deleted']);
    }
}
