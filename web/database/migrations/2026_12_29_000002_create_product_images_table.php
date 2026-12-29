<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Satu foto per produk (products.image_path) menjadi galeri; foto lama ikut dipindahkan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id(); // urutan unggah; gambar pertama menjadi sampul
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        foreach (DB::table('products')->whereNotNull('image_path')->get(['id', 'image_path']) as $product) {
            DB::table('product_images')->insert([
                'product_id' => $product->id, 'path' => $product->image_path,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->string('image_path')->nullable());

        // Kolom lama hanya memuat satu foto, jadi hanya sampul yang kembali.
        foreach (DB::table('product_images')->orderByDesc('id')->get() as $image) {
            DB::table('products')->where('id', $image->product_id)->update(['image_path' => $image->path]);
        }

        Schema::drop('product_images');
    }
};
