<?php

use Illuminate\Support\Facades\Route;

$prefix = config('approval.api_prefix', 'api/approval');
$middleware = config('approval.api_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::get('policies', [\ApprovalEngine\Http\Controllers\PolicyController::class, 'index']);
    Route::get('policies/{id}', [\ApprovalEngine\Http\Controllers\PolicyController::class, 'show']);
    Route::post('policies', [\ApprovalEngine\Http\Controllers\PolicyController::class, 'store']);
    Route::put('policies/{id}', [\ApprovalEngine\Http\Controllers\PolicyController::class, 'update']);
    Route::delete('policies/{id}', [\ApprovalEngine\Http\Controllers\PolicyController::class, 'destroy']);

    Route::get('policy-conditions', [\ApprovalEngine\Http\Controllers\PolicyConditionController::class, 'index']);
    Route::post('policy-conditions', [\ApprovalEngine\Http\Controllers\PolicyConditionController::class, 'store']);
    Route::put('policy-conditions/{id}', [\ApprovalEngine\Http\Controllers\PolicyConditionController::class, 'update']);
    Route::delete('policy-conditions/{id}', [\ApprovalEngine\Http\Controllers\PolicyConditionController::class, 'destroy']);

    Route::get('policy-steps', [\ApprovalEngine\Http\Controllers\PolicyStepController::class, 'index']);
    Route::post('policy-steps', [\ApprovalEngine\Http\Controllers\PolicyStepController::class, 'store']);
    Route::put('policy-steps/{id}', [\ApprovalEngine\Http\Controllers\PolicyStepController::class, 'update']);
    Route::delete('policy-steps/{id}', [\ApprovalEngine\Http\Controllers\PolicyStepController::class, 'destroy']);

    Route::get('policy-step-targets', [\ApprovalEngine\Http\Controllers\PolicyStepTargetController::class, 'index']);
    Route::post('policy-step-targets', [\ApprovalEngine\Http\Controllers\PolicyStepTargetController::class, 'store']);
    Route::put('policy-step-targets/{id}', [\ApprovalEngine\Http\Controllers\PolicyStepTargetController::class, 'update']);
    Route::delete('policy-step-targets/{id}', [\ApprovalEngine\Http\Controllers\PolicyStepTargetController::class, 'destroy']);

    Route::get('requests', [\ApprovalEngine\Http\Controllers\RequestController::class, 'index']);
    Route::post('requests', [\ApprovalEngine\Http\Controllers\RequestController::class, 'store']);
    Route::get('requests/{id}', [\ApprovalEngine\Http\Controllers\RequestController::class, 'show']);
    Route::get('requests/{id}/history', [\ApprovalEngine\Http\Controllers\RequestController::class, 'history']);
    Route::post('requests/{id}/approve', [\ApprovalEngine\Http\Controllers\RequestController::class, 'approve']);
    Route::post('requests/{id}/reject', [\ApprovalEngine\Http\Controllers\RequestController::class, 'reject']);

    Route::get('delegations', [\ApprovalEngine\Http\Controllers\DelegationController::class, 'index']);
    Route::get('delegations/{id}', [\ApprovalEngine\Http\Controllers\DelegationController::class, 'show']);
    Route::post('delegations', [\ApprovalEngine\Http\Controllers\DelegationController::class, 'store']);
    Route::put('delegations/{id}', [\ApprovalEngine\Http\Controllers\DelegationController::class, 'update']);
    Route::delete('delegations/{id}', [\ApprovalEngine\Http\Controllers\DelegationController::class, 'destroy']);

    Route::get('hash-field-configs', [\ApprovalEngine\Http\Controllers\HashFieldConfigController::class, 'index']);
    Route::post('hash-field-configs', [\ApprovalEngine\Http\Controllers\HashFieldConfigController::class, 'store']);
    Route::put('hash-field-configs/{id}', [\ApprovalEngine\Http\Controllers\HashFieldConfigController::class, 'update']);
    Route::delete('hash-field-configs/{id}', [\ApprovalEngine\Http\Controllers\HashFieldConfigController::class, 'destroy']);

    Route::get('escalations', [\ApprovalEngine\Http\Controllers\EscalationController::class, 'index']);
});
