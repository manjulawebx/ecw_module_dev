<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalHashFieldConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HashFieldConfigController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalHashFieldConfig::query();

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }

        $configs = $query->orderBy('module')->orderBy('document_type')->get();

        return response()->json(['data' => $configs]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'module' => 'required|string|max:50',
            'document_type' => 'required|string|max:50',
            'hash_fields' => 'required|array|min:1',
            'hash_fields.*' => 'required|string|max:64',
        ]);

        // Check uniqueness
        $exists = ApprovalHashFieldConfig::where('module', $validated['module'])
            ->where('document_type', $validated['document_type'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => "Hash field config already exists for {$validated['module']}/{$validated['document_type']}. Use PUT to update.",
            ], 422);
        }

        $config = ApprovalHashFieldConfig::create($validated);

        return response()->json(['data' => $config], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $config = ApprovalHashFieldConfig::findOrFail($id);

        $validated = $request->validate([
            'module' => 'sometimes|string|max:50',
            'document_type' => 'sometimes|string|max:50',
            'hash_fields' => 'sometimes|array|min:1',
            'hash_fields.*' => 'required|string|max:64',
        ]);

        // Check uniqueness if module or document_type is changing
        if (isset($validated['module']) || isset($validated['document_type'])) {
            $module = $validated['module'] ?? $config->module;
            $docType = $validated['document_type'] ?? $config->document_type;

            $exists = ApprovalHashFieldConfig::where('module', $module)
                ->where('document_type', $docType)
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => "Hash field config already exists for {$module}/{$docType}.",
                ], 422);
            }
        }

        $config->update($validated);

        return response()->json(['data' => $config->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $config = ApprovalHashFieldConfig::findOrFail($id);
        $config->delete();

        return response()->json(['message' => 'Hash field config deleted']);
    }
}
