<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_export_cases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('product_catalog_items')->restrictOnDelete();
            $table->string('product_name')->nullable();
            $table->text('product_description')->nullable();
            $table->json('technical_answers')->nullable();
            $table->longText('exporter_information')->nullable(); 
            $table->longText('shipment_information')->nullable();
            $table->json('classification_result')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->timestamp('classified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_export_cases');
    }
};
