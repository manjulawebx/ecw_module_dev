<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_policies', function (Blueprint $table) {
            $table->id();
            $table->string('policy_code', 64)->unique()->comment('Human readable key e.g. INVOICE_STD, PO_HIGH');
            $table->string('module', 50)->comment('invoice, inventory, procurement, work_order, warranty');
            $table->string('document_type', 50)->comment('Logical document name');
            $table->string('name', 120)->comment('Display name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['module', 'document_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_policies');
    }
};
