<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hs_reference_datasets', function (Blueprint $table): void {
            $table->string('slug')->primary();
            $table->json('payload');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hs_reference_datasets');
    }
};
