<?php

namespace Tests\Feature;

use App\Models\ExportDocument;
use App\Models\ProductCatalogItem;
use App\Models\ProductExportCase;
use App\Models\User;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Shared helpers for the Packing List and Shipping Instruction tests. Not a test itself. */
abstract class DocumentTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.documents_disk' => 'local']);
        Storage::fake('local');
        $this->seed(ProductCatalogSeeder::class);
        $this->user = User::factory()->create();
    }

    protected function makeCase(?User $owner = null, array $overrides = []): ProductExportCase
    {
        $product = ProductCatalogItem::where('slug', 'electric-kettle')->firstOrFail();

        return ProductExportCase::create(array_merge([
            'user_id' => ($owner ?? $this->user)->id,
            'product_id' => $product->id,
            'product_name' => 'Electric Kettle',
            'product_description' => 'Portable electric kettle for heating water.',
            'technical_answers' => ['heating_source' => 'electric'],
            'exporter_information' => [
                'business_name' => 'CV Batam Sejahtera', 'business_address' => "Jl. Industri 12\nBatam",
                'identity_type' => 'NIB', 'identity_number' => '1234567890123',
                'contact_email' => 'export@batam.example', 'contact_phone' => '+62 812 0000 0000',
            ],
            'shipment_information' => [
                'quantity' => 100, 'quantity_unit' => 'PCS', 'unit_price' => 12.5, 'currency' => 'USD',
                'net_weight_kg' => 250, 'gross_weight_kg' => 280, 'packaging_type' => 'karton',
                'length_cm' => 60, 'width_cm' => 40, 'height_cm' => 30,
                'buyer_unknown' => false, 'buyer_name' => 'Marina Trading Pte Ltd', 'buyer_address' => '21 Raffles Place, Singapore',
                'incoterm' => 'FOB', 'incoterm_place' => 'Batam', 'payment_method' => 'TT',
            ],
            'classification_result' => [
                'status' => 'candidate_unverified', 'hs_code_8' => null,
                'hs_code_8_candidate' => '85167910', 'review_required' => true,
            ],
            'status' => 'completed', 'current_step' => 6, 'classified_at' => now(),
        ], $overrides));
    }

    protected function docxXml(ExportDocument $document): string
    {
        $zip = new ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('local')->path($document->file_path)) === true);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        return $xml;
    }
}
