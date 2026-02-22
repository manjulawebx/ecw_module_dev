<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_policy_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('approval_policies');
            $table->integer('step_order')->comment('1,2,3... same number = parallel');
            $table->string('step_name', 120);
            $table->string('logic_type', 10)->default('ALL')->comment('ALL, ANY');
            $table->integer('required_count')->nullable()->comment('Used when logic_type=ANY (e.g. 2 of N)');
            $table->boolean('allow_reject_stop')->default(true)->comment('Reject ends workflow');
            $table->integer('sla_hours')->nullable()->comment('SLA duration for this step');
            $table->integer('escalation_after_hours')->nullable()->comment('When escalation triggers');
            $table->string('escalation_target_type', 20)->default('NONE')->comment('NONE, ROLE, POLICY');
            $table->string('escalation_target_code', 64)->nullable()->comment('ROLE code or POLICY code');
            $table->timestamps();

            $table->unique(['policy_id', 'step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_policy_steps');
    }
};
