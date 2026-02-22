<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_request_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('approval_requests')->cascadeOnDelete();
            $table->integer('step_order');
            $table->string('step_name', 120)->nullable();
            $table->string('logic_type', 10)->comment('ALL, ANY');
            $table->integer('required_count')->nullable();
            $table->string('status', 20)->default('PENDING')->comment('PENDING, APPROVED, REJECTED, SKIPPED');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('due_at')->nullable();

            $table->unique(['request_id', 'step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_request_steps');
    }
};
