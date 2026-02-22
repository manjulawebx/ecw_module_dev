<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/approval-test', [App\Http\Controllers\ApprovalTestController::class, 'index'])->name('approval.test');

Route::prefix('approval-admin')->name('approval.admin.')->group(function () {
    Route::get('/', [App\Http\Controllers\ApprovalAdminController::class, 'index'])->name('index');
    Route::get('/policies', [App\Http\Controllers\ApprovalAdminController::class, 'policies'])->name('policies');
    Route::get('/policies/{id}/edit', [App\Http\Controllers\ApprovalAdminController::class, 'policyEdit'])->name('policy.edit');
    Route::get('/delegations', [App\Http\Controllers\ApprovalAdminController::class, 'delegations'])->name('delegations');
    Route::get('/requests', [App\Http\Controllers\ApprovalAdminController::class, 'requests'])->name('requests');
    Route::get('/hash-field-configs', [App\Http\Controllers\ApprovalAdminController::class, 'hashFieldConfigs'])->name('hash-field-configs');
    Route::get('/escalations', [App\Http\Controllers\ApprovalAdminController::class, 'escalations'])->name('escalations');
});
