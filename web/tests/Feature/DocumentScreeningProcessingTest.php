<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class DocumentScreeningProcessingTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_screening_redirects_to_processing_page(): void
    {
        Http::fake([
            '*/ocr/extract/batch' => Http::response([
                [
                    'source_file' => 'invoice.pdf',
                    'document_type' => 'commercial_invoice',
                    'raw_text' => 'Commercial invoice',
                    'fields' => [
                        'invoice_number' => 'E 01',
                        'hs_codes' => ['84099341'],
                        'quantity' => 26,
                        'unit_price' => 28700,
                        'seller' => ['name' => 'XYZ INTERNATIONAL INC'],
                        'buyer' => ['name' => 'ABC Logistics'],
                        'line_items' => [
                            [
                                'description' => 'Diesel Engine',
                                'hs_code' => '84099341',
                                'quantity' => 26,
                                'unit' => 'PCS',
                                'unit_price' => 28700,
                            ],
                        ],
                    ],
                    'confidence' => 0.778,
                    'validation_errors' => [],
                ],
            ], 200),
        ]);

        $exporter = User::factory()->create();
        $file = UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf');

        $response = $this->actingAs($exporter)
            ->postJson(route('screenings.upload.start'), ['files' => [$file]]);

        $response->assertOk()
            ->assertJsonPath('redirect', route('screenings.processing'))
            ->assertJsonPath('results.0.fields.invoice_number', 'E 01');

        $this->actingAs($exporter)
            ->get(route('screenings.processing'))
            ->assertOk()
            ->assertSee('Extracting Document Information')
            ->assertSee('E 01')
            ->assertSee('84099341')
            ->assertSee('26 PCS');
    }

    public function test_processing_page_shows_the_contents_of_every_document(): void
    {
        session([
            'screening_filenames' => ['invoice.docx', 'packing.docx', 'photo.png'],
            'screening_results' => [
                [
                    'document_type' => 'commercial_invoice',
                    'raw_text' => 'Invoice text',
                    'fields' => [
                        'invoice_number' => 'INV-1',
                        'seller' => ['name' => 'Achul Battery'],
                        'line_items' => [
                            ['description' => 'Battery', 'hs_code' => '85076090', 'quantity' => 2.5, 'unit_price' => 300],
                            ['description' => 'Cable', 'hs_code' => '85444200', 'quantity' => 4, 'unit' => 'PCS', 'unit_price' => null],
                        ],
                    ],
                    'validation_errors' => ['Invoice warning.'],
                ],
                [
                    'document_type' => 'packing_list',
                    'raw_text' => 'Packing list <b>text</b>',
                    'fields' => ['gross_weight' => '350', 'dimensions' => ['40 x 30 x 25 cm']],
                    'validation_errors' => [],
                ],
                ['document_type' => 'unknown', 'raw_text' => '', 'fields' => []],
            ],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('screenings.processing'))
            ->assertOk()
            ->assertSeeInOrder([
                'Text found in 2 of 3 documents.', 'Key fields found in 2 of 3 documents.',
                'INV-1', 'Achul Battery', 'Buyer', 'Not found',
                'Battery', '85076090', '2.5', 'Cable', '85444200', '4 PCS', 'Unit price (item 2)', 'Not found',
                'Packing List', '350', '40 x 30 x 25 cm', 'Packing list <b>text</b>',
                'Unknown document', 'No text could be read from this document.',
            ])
            ->assertSee('Invoice warning.')
            ->assertDontSee('2.5 PCS')
            ->assertDontSee('300 IDR');
    }

    public function test_processing_page_requires_completed_upload(): void
    {
        $exporter = User::factory()->create();

        $this->actingAs($exporter)
            ->get(route('screenings.processing'))
            ->assertRedirect(route('screenings.upload'));
    }

    public function test_validation_page_requires_completed_upload(): void
    {
        $exporter = User::factory()->create();

        $this->actingAs($exporter)
            ->get(route('screenings.validation'))
            ->assertRedirect(route('screenings.upload'));
    }

    public function test_completed_upload_can_open_validation_page(): void
    {
        $exporter = User::factory()->create();

        session([
            'screening_results' => [
                [
                    'document_type' => 'commercial_invoice',
                    'fields' => [
                        'product_description' => 'USB-C Cable',
                        'hs_codes' => ['85444200'],
                        'quantity' => 1000,
                    ],
                    'validation_errors' => [],
                ],
            ],
        ]);

        $this->actingAs($exporter)
            ->get(route('screenings.validation'))
            ->assertOk()
            ->assertSee('Document Validation')
            ->assertSee('Result')
            ->assertSee('USB-C Cable');
    }
}
