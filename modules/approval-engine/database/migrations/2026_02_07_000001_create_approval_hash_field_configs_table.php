<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_hash_field_configs', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50)->comment('e.g. gatepass, invoice');
            $table->string('document_type', 50)->comment('e.g. jobcard, invoice');
            $table->json('hash_fields')->comment('Payload fields used to compute document_hash');
            $table->timestamps();

            $table->unique(['module', 'document_type'], 'uq_hash_module_doctype');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_hash_field_configs');
    }
};
