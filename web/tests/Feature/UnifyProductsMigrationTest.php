<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ExportDocument;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Data lama (identifikasi + katalog) harus utuh setelah disatukan. */
class UnifyProductsMigrationTest extends TestCase
{
    private const MIGRATION = 'database/migrations/2026_12_29_000001_unify_products_and_exporter_profiles.php';

    public function test_cases_and_listings_become_products(): void
    {
        $older = array_values(array_filter(
            glob(database_path('migrations/*.php')),
            fn (string $file) => basename($file) < basename(self::MIGRATION)
        ));
        Artisan::call('migrate', ['--path' => $older, '--realpath' => true]);
        $this->seed(ProductCatalogSeeder::class);

        $exporter = User::factory()->create();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $typeId = DB::table('product_catalog_items')->where('slug', 'electric-kettle')->value('id');
        $secret = fn (array $data) => Crypt::encryptString(json_encode($data));
        $case = fn (string $id, array $extra) => DB::table('product_export_cases')->insert($extra + [
            'id' => $id, 'user_id' => $exporter->id, 'product_id' => $typeId, 'product_name' => 'Kettle',
            'product_description' => 'Boils water', 'status' => 'completed', 'current_step' => 6,
            'classification_result' => json_encode(['status' => 'candidate_unverified', 'hs_code_8_candidate' => '85167910']),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $done = '00000000-0000-4000-8000-000000000001';
        $case($done, [
            'exporter_information' => $secret(['business_name' => 'CV Batam', 'identity_type' => 'NIB', 'identity_number' => '1234567890123']),
            'shipment_information' => $secret(['quantity' => 10.6, 'quantity_unit' => 'PCS', 'unit_price' => 12.5, 'currency' => 'SGD', 'gross_weight_kg' => 5, 'buyer_name' => 'Marina Trading']),
        ]);
        $draft = '00000000-0000-4000-8000-000000000002';
        $case($draft, ['status' => 'draft', 'current_step' => 3, 'shipment_information' => 'rusak']);

        $documentId = '00000000-0000-4000-8000-000000000003';
        DB::table('export_documents')->insert([
            'id' => $documentId, 'user_id' => $exporter->id, 'product_export_case_id' => $done, 'document_type' => 'commercial_invoice',
            'data' => $secret(['buyer_name' => 'Marina Trading']), 'source_snapshot' => $secret([]), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $listingId = DB::table('listings')->insertGetId([
            'user_id' => $exporter->id, 'name' => 'Kopi Gayo', 'description' => 'Arabika', 'price' => 8, 'moq' => 50, 'unit' => 'kg',
            'hs_code' => '0901.11', 'location' => 'Aceh, Indonesia', 'image_path' => 'listings/kopi.jpg', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('conversations')->insert(['buyer_id' => $buyer->id, 'exporter_id' => $exporter->id, 'listing_id' => $listingId]);

        Artisan::call('migrate'); // penyatuan produk, lalu galeri gambar

        $product = Product::findOrFail($done);
        $this->assertSame([11, 'PCS', 'SGD', '85167910', 'Kettle'], [$product->quantity, $product->unit, $product->currency, $product->hs_code, $product->name]);
        $this->assertEquals(12.5, $product->price);
        $this->assertNull($product->published_at);
        $this->assertSame('Electric Kettle', $product->type->name);
        $this->assertStringContainsString('Marina Trading', Crypt::decryptString($product->getRawOriginal('shipment_information')));
        $this->assertSame($done, ExportDocument::findOrFail($documentId)->product->id);

        $this->assertSame(['draft', 2, null, null], [Product::find($draft)->status, Product::find($draft)->current_step, Product::find($draft)->quantity, Product::find($draft)->hs_code]);

        $profile = $exporter->exporterProfile;
        $this->assertSame(['CV Batam', '1234567890123', 'Aceh, Indonesia'], [$profile->business_name, $profile->identity_number, $profile->location]);

        $coffee = Product::where('name', 'Kopi Gayo')->firstOrFail();
        $this->assertNotNull($coffee->published_at);
        $this->assertSame(['KG', 'USD', 50, '0901.11', 'listings/kopi.jpg'], [$coffee->unit, $coffee->currency, $coffee->moq, $coffee->hs_code, $coffee->coverImage->path]);
        $this->assertSame($coffee->id, Conversation::firstOrFail()->product_id);
        $this->assertFalse(Schema::hasTable('listings'));

        $this->actingAs($exporter)->get(route('products.show', $coffee))->assertOk()->assertSee('Entered manually');
        $this->get(route('products.index'))->assertOk()->assertSee('Kopi Gayo')->assertSee('Kettle');
        $this->get(route('documents.types', $coffee))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee('Uncategorized');
    }
}
