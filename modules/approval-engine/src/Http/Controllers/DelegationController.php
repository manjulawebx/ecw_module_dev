<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalDelegation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DelegationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalDelegation::query();

        if ($request->filled('delegator_user_id')) {
            $query->where('delegator_user_id', $request->delegator_user_id);
        }
        if ($request->filled('delegate_user_id')) {
            $query->where('delegate_user_id', $request->delegate_user_id);
        }
        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true)
                ->where('start_at', '<=', now())
                ->where('end_at', '>=', now());
        }

        $delegations = $query->orderByDesc('created_at')->get();

        return response()->json(['data' => $delegations]);
    }

    public function show(int $id): JsonResponse
    {
        $delegation = ApprovalDelegation::findOrFail($id);

        return response()->json(['data' => $delegation]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'delegator_user_id' => 'required|integer',
            'delegate_user_id' => 'required|integer',
            'role_scope_code' => 'nullable|string|max:64',
            'module_scope' => 'nullable|string|max:50',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
        ]);

        $delegation = ApprovalDelegation::create($validated);

        return response()->json(['data' => $delegation], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $delegation = ApprovalDelegation::findOrFail($id);

        $validated = $request->validate([
            'role_scope_code' => 'nullable|string|max:64',
            'module_scope' => 'nullable|string|max:50',
            'start_at' => 'sometimes|date',
            'end_at' => 'sometimes|date',
            'is_active' => 'boolean',
        ]);

        if (isset($validated['end_at']) && isset($validated['start_at']) && $validated['end_at'] <= $validated['start_at']) {
            return response()->json(['message' => 'end_at must be after start_at'], 422);
        }

        $delegation->update($validated);

        return response()->json(['data' => $delegation->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $delegation = ApprovalDelegation::findOrFail($id);
        $delegation->update(['is_active' => false]);

        return response()->json(['message' => 'Delegation deactivated']);
    }
}
