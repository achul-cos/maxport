<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Satu data produk: product_export_cases (identifikasi HS) + listings (katalog) menjadi products.
 * Data eksportir pindah ke exporter_profiles (satu per pengguna).
 *
 * Kolom lama exporter_information dan shipment_information sengaja dibiarkan (tidak dibaca
 * aplikasi) supaya data pembeli dan syarat transaksi lama tidak hilang. Hapus lewat migrasi
 * terpisah setelah datanya dipastikan tidak diperlukan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exporter_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('location')->nullable(); // tampil di katalog
            // Terenkripsi di model.
            $table->text('business_name')->nullable();
            $table->text('business_address')->nullable();
            $table->string('identity_type', 10)->nullable();
            $table->text('identity_number')->nullable();
            $table->text('contact_email')->nullable();
            $table->text('contact_phone')->nullable();
            $table->timestamps();
        });

        Schema::rename('product_export_cases', 'products');

        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('product_id', 'product_type_id');
            $table->renameColumn('product_name', 'name');
            $table->renameColumn('product_description', 'description');
        });

        Schema::table('products', function (Blueprint $table) {
            // Produk katalog lama tidak punya jenis produk untuk klasifikasi HS.
            $table->unsignedBigInteger('product_type_id')->nullable()->change();
            $table->string('hs_code', 12)->nullable()->index();
            $table->unsignedBigInteger('quantity')->nullable();
            $table->string('unit', 30)->nullable();
            $table->unsignedInteger('moq')->nullable();
            $table->decimal('price', 18, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->decimal('net_weight_kg', 14, 3)->nullable();
            $table->decimal('gross_weight_kg', 14, 3)->nullable();
            $table->string('packaging_type', 20)->nullable();
            $table->decimal('length_cm', 10, 2)->nullable();
            $table->decimal('width_cm', 10, 2)->nullable();
            $table->decimal('height_cm', 10, 2)->nullable();
            $table->string('image_path')->nullable();
            $table->timestamp('published_at')->nullable()->index(); // null = tidak tampil di katalog
            $table->index(['user_id', 'status']);
        });

        Schema::table('export_documents', function (Blueprint $table) {
            $table->renameColumn('product_export_case_id', 'product_id');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignUuid('product_id')->nullable()->constrained('products')->nullOnDelete();
        });

        $this->fillFromCases();
        $this->moveListings();

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('listing_id');
        });
        Schema::drop('listings');
    }

    public function down(): void
    {
        throw new RuntimeException('Penyatuan produk tidak bisa dibalik otomatis. Pulihkan dari backup database.');
    }

    private function fillFromCases(): void
    {
        $profiles = [];

        foreach (DB::table('products')->orderBy('updated_at')->get() as $row) {
            $shipment = $this->decrypt($row->shipment_information);
            $exporter = $this->decrypt($row->exporter_information);
            $result = json_decode($row->classification_result ?? '', true) ?: [];
            $number = fn (string $key) => is_numeric($shipment[$key] ?? null) ? $shipment[$key] : null;

            DB::table('products')->where('id', $row->id)->update([
                'hs_code' => $row->status === 'completed'
                    ? ($result['hs_code_8'] ?? $result['hs_code_8_candidate'] ?? null)
                    : null,
                // Jumlah ekspor sekarang bilangan bulat; pecahan lama dibulatkan, minimal 1.
                'quantity' => $number('quantity') === null ? null : max(1, (int) round((float) $number('quantity'))),
                'unit' => $shipment['quantity_unit'] ?? null,
                'price' => $number('unit_price'),
                'currency' => $shipment['currency'] ?? null,
                'net_weight_kg' => $number('net_weight_kg'),
                'gross_weight_kg' => $number('gross_weight_kg'),
                'packaging_type' => $shipment['packaging_type'] ?? null,
                'length_cm' => $number('length_cm'),
                'width_cm' => $number('width_cm'),
                'height_cm' => $number('height_cm'),
                'current_step' => $row->status === 'completed' || $shipment ? 3 : 2,
            ]);

            // Urut dari yang terlama, jadi isian terbaru yang dipakai.
            if ($exporter) {
                $profiles[$row->user_id] = $exporter;
            }
        }

        foreach ($profiles as $userId => $info) {
            $secret = fn (string $key) => filled($info[$key] ?? null) ? Crypt::encryptString((string) $info[$key]) : null;

            DB::table('exporter_profiles')->insert([
                'user_id' => $userId,
                'business_name' => $secret('business_name'),
                'business_address' => $secret('business_address'),
                'identity_type' => $info['identity_type'] ?? null,
                'identity_number' => $secret('identity_number'),
                'contact_email' => $secret('contact_email'),
                'contact_phone' => $secret('contact_phone'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function moveListings(): void
    {
        foreach (DB::table('listings')->orderBy('id')->get() as $listing) {
            $id = (string) Str::uuid();
            $unit = mb_strtoupper($listing->unit);

            DB::table('products')->insert([
                'id' => $id,
                'user_id' => $listing->user_id,
                'name' => $listing->name,
                'description' => $listing->description,
                'hs_code' => $listing->hs_code,
                'price' => $listing->price,
                'currency' => 'USD', // katalog lama selalu USD
                'moq' => $listing->moq,
                'unit' => in_array($unit, ['PCS', 'KG', 'BOX', 'SET', 'CARTON', 'UNIT'], true) ? $unit : $listing->unit,
                'image_path' => $listing->image_path,
                'status' => 'completed',
                'current_step' => 3,
                'published_at' => $listing->created_at ?? now(),
                'created_at' => $listing->created_at,
                'updated_at' => $listing->updated_at,
            ]);

            DB::table('conversations')->where('listing_id', $listing->id)->update(['product_id' => $id]);

            if (filled($listing->location)) {
                $updated = DB::table('exporter_profiles')->where('user_id', $listing->user_id)->update(['location' => $listing->location]);
                if ($updated === 0) {
                    DB::table('exporter_profiles')->insert([
                        'user_id' => $listing->user_id, 'location' => $listing->location,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /** Data yang tidak bisa dibuka (APP_KEY sudah berganti) dilewati; kolom aslinya tetap ada. */
    private function decrypt(?string $value): array
    {
        if ($value === null) {
            return [];
        }

        try {
            return json_decode(Crypt::decryptString($value), true) ?: [];
        } catch (DecryptException $e) {
            report($e);

            return [];
        }
    }
};
