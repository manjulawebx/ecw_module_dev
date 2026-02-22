<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('approval_requests')->cascadeOnDelete();
            $table->foreignId('step_id')->constrained('approval_request_steps')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_user_id');
            $table->string('action', 20)->comment('APPROVE, REJECT, COMMENT, ESCALATE, RESET');
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
    }
};
