<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_request_approvers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_step_id')->constrained('approval_request_steps')->cascadeOnDelete();
            $table->unsignedBigInteger('approver_user_id');
            $table->boolean('is_delegated')->default(false);
            $table->unsignedBigInteger('delegate_user_id')->nullable()->comment('The delegate user who acted on behalf of approver_user_id');
            $table->string('status', 20)->default('PENDING')->comment('PENDING, APPROVED, REJECTED, SKIPPED');
            $table->timestamp('acted_at')->nullable();

            $table->unique(['request_step_id', 'approver_user_id'], 'uq_req_step_approver');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_request_approvers');
    }
};
