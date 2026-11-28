<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_hs_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('product_catalog_items')->cascadeOnDelete();
            $table->string('hs_code', 8); 
            $table->string('description');
            $table->json('conditions');
            $table->string('source_title');
            $table->string('source_url');
            $table->string('reference_edition', 40);
            $table->string('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['product_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_hs_rules');
    }
};
