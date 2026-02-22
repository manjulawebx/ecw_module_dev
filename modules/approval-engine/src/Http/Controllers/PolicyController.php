<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PolicyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalPolicy::query()->with(['steps.targets', 'conditions']);

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }
        if ($request->has('active_only')) {
            $query->where('is_active', $request->boolean('active_only'));
        }

        $policies = $query->orderBy('module')->orderBy('document_type')->get();

        return response()->json(['data' => $policies]);
    }

    public function show(int $id): JsonResponse
    {
        $policy = ApprovalPolicy::with(['steps.targets', 'conditions'])->findOrFail($id);

        return response()->json(['data' => $policy]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'policy_code' => 'required|string|max:64|unique:approval_policies,policy_code',
            'module' => 'required|string|max:50',
            'document_type' => 'required|string|max:50',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $policy = ApprovalPolicy::create(array_merge($validated, ['is_active' => $validated['is_active'] ?? true]));

        return response()->json(['data' => $policy->load(['steps.targets', 'conditions'])], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $policy = ApprovalPolicy::findOrFail($id);

        $validated = $request->validate([
            'policy_code' => 'sometimes|string|max:64|unique:approval_policies,policy_code,' . $id,
            'module' => 'sometimes|string|max:50',
            'document_type' => 'sometimes|string|max:50',
            'name' => 'sometimes|string|max:120',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $policy->update($validated);

        return response()->json(['data' => $policy->fresh(['steps.targets', 'conditions'])]);
    }

    public function destroy(int $id): JsonResponse
    {
        $policy = ApprovalPolicy::findOrFail($id);
        $policy->delete();

        return response()->json(['message' => 'Policy deleted']);
    }
}
