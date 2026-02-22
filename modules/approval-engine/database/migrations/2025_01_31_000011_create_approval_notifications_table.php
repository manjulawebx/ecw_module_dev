<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('approval_requests')->cascadeOnDelete();
            $table->string('notification_type', 50)->nullable();
            $table->unsignedBigInteger('recipient_user_id')->nullable();
            $table->string('channel', 50)->nullable()->comment('email, in_app, etc');
            $table->string('status', 20)->default('PENDING');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_notifications');
    }
};
