<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('approval_requests')->cascadeOnDelete();
            $table->integer('step_order');
            $table->string('escalation_type', 20)->default('SLA')->comment('SLA, MANUAL');
            $table->string('escalated_to', 64)->nullable()->comment('ROLE or POLICY code');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_escalations');
    }
};
