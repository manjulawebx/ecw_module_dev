<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50);
            $table->string('document_type', 50);
            $table->unsignedBigInteger('document_id');
            $table->foreignId('policy_id')->constrained('approval_policies');
            $table->string('status', 20)->default('PENDING')->comment('PENDING, APPROVED, REJECTED, CANCELLED');
            $table->integer('current_step_order')->default(1);
            $table->integer('version')->default(1)->comment('Incremented on re-approval');
            $table->char('document_hash', 64)->nullable()->comment('Hash of critical fields');
            $table->unsignedBigInteger('requested_by')->comment('User ID');
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();

            $table->index(['module', 'document_type', 'document_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
