<?php

namespace ApprovalEngine\Http\Controllers;

use ApprovalEngine\Models\ApprovalEscalation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EscalationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ApprovalEscalation::query()->with(['request']);

        if ($request->filled('request_id')) {
            $query->where('request_id', $request->request_id);
        }
        if ($request->filled('escalation_type')) {
            $query->where('escalation_type', $request->escalation_type);
        }

        $escalations = $query->orderByDesc('created_at')->get();

        return response()->json(['data' => $escalations]);
    }
}
