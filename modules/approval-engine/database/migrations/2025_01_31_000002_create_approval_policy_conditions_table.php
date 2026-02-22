<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_policy_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('approval_policies');
            $table->string('field_name', 64)->comment('amount, qty, department_code, priority');
            $table->string('operator', 20)->comment('=, !=, >, >=, <, <=, IN, BETWEEN');
            $table->string('value_from', 255);
            $table->string('value_to', 255)->nullable()->comment('Used only for BETWEEN');
            $table->integer('priority')->default(100)->comment('Lower number = evaluated first');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['policy_id', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_policy_conditions');
    }
};
