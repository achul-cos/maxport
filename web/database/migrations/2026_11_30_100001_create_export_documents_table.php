<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('product_export_case_id')
                ->constrained('product_export_cases')
                ->cascadeOnDelete();

            $table->string('document_type', 40);            // e.g. commercial_invoice
            $table->string('document_number', 100)->nullable();
            $table->date('document_date')->nullable();
            $table->string('status', 20)->default('draft'); // draft | generated | failed

            $table->longText('data');                       // editable form fields (encrypted JSON)
            $table->longText('source_snapshot');            // copy of ExportDocumentPayload at creation (encrypted JSON)

            $table->string('file_disk', 30)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_format', 10)->default('docx');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'document_type']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_documents');
    }
};
