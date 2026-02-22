<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_request_approvers', function (Blueprint $table) {
            $table->renameColumn('delegated_from_user_id', 'delegate_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('approval_request_approvers', function (Blueprint $table) {
            $table->renameColumn('delegate_user_id', 'delegated_from_user_id');
        });
    }
};
