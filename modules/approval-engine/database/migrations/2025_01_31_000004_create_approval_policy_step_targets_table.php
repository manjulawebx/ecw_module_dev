<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_policy_step_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('step_id')->constrained('approval_policy_steps');
            $table->string('target_type', 20)->comment('ROLE, USER, DEPARTMENT');
            $table->string('target_code', 64)->comment('ROLE_CODE | USER_ID | DEPT_CODE');
            $table->timestamps();

            $table->index(['target_type', 'target_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_policy_step_targets');
    }
};
