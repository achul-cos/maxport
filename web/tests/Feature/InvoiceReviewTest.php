<?php

namespace Tests\Feature;

use App\Models\ExportDocument;
use App\Models\ProductCatalogItem;
use App\Models\ProductExportCase;
use App\Models\User;
use App\Services\Documents\InvoiceReviewer;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class InvoiceReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->seed(ProductCatalogSeeder::class);
        $this->user = User::factory()->create();
    }

    private function invoice(?User $owner = null, array $data = [], bool $hsVerified = false): ExportDocument
    {
        $owner ??= $this->user;
        $case = ProductExportCase::create([
            'user_id' => $owner->id,
            'product_id' => ProductCatalogItem::firstOrFail()->id,
            'product_name' => 'Electric Kettle',
            'status' => 'completed',
        ]);

        return ExportDocument::create([
            'user_id' => $owner->id,
            'product_export_case_id' => $case->id,
            'document_type' => 'commercial_invoice',
            'document_number' => 'INV-1',
            'status' => 'generated',
            'generated_at' => now(),
            'source_snapshot' => ['product' => $hsVerified
                ? ['hs_code_8' => '85167910', 'hs_review_required' => false]
                : ['hs_code_8_candidate' => '85167910']],
            'data' => array_merge([
                'invoice_number' => 'INV-1', 'invoice_date' => '2026-12-29', 'currency' => 'USD',
                'exporter_name' => 'CV Batam Sejahtera', 'exporter_address' => "Jl. Industri 12\nBatam",
                'exporter_email' => 'export@batam.example', 'exporter_nib' => '1234567890123', 'exporter_npwp' => '',
                'buyer_name' => 'Marina Trading Pte Ltd', 'buyer_address' => '21 Raffles Place, Singapore',
                'consignee_name' => '', 'consignee_address' => '',
                'product_name' => 'Electric Kettle', 'product_description' => 'Portable kettle',
                'hs_code' => '85167910', 'country_of_origin' => 'Indonesia',
                'quantity' => 100, 'unit' => 'PCS', 'unit_price' => 12.5,
                'incoterms' => 'FOB', 'named_place' => 'Batam', 'payment_method' => 'TT',
            ], $data),
        ]);
    }

    /** What the OCR service returns for the invoice above. */
    private function ocr(array $overrides = []): array
    {
        $buyer = ['name' => 'Marina Trading Pte Ltd', 'address' => '21 Raffles Place, Singapore'];

        return array_merge([
            'invoice_number' => 'INV-1', 'invoice_date' => '29 Desember 2026', 'currency' => 'USD',
            'seller' => [
                'name' => 'CV. Batam Sejahtera', 'address' => 'Jl. Industri 12, Batam',
                'email' => 'export@batam.example', 'nib' => '1234567890123',
            ],
            'buyer' => $buyer, 'consignee' => $buyer,
            'product_name' => 'Electric Kettle', 'product_description' => 'Portable kettle',
            'hs_code' => '85167910', 'country_of_origin' => 'Indonesia',
            'quantity' => 100.0, 'unit' => 'PCS', 'unit_price' => 12.5,
            'line_items' => [['quantity' => 100.0, 'unit_price' => 12.5, 'total' => 1250.0]],
            'incoterms' => 'FOB', 'named_place' => 'Batam', 'payment_method' => 'Telegraphic Transfer (T/T)',
            'subtotal' => 1250.0, 'discount' => 0.0, 'additional_charges' => 0.0, 'freight' => 0.0,
            'insurance' => 0.0, 'grand_total' => 1250.0,
        ], $overrides);
    }

    /** @return array<string,string> key => status, without the passed checks */
    private function findings(array $ocr, ?ExportDocument $document = null, bool $docx = true): array
    {
        $checks = app(InvoiceReviewer::class)->review($ocr, $document, $docx);

        return collect($checks)->where('status', '!=', 'passed')->pluck('status', 'key')->all();
    }

    public function test_matching_invoice_has_no_findings(): void
    {
        $this->assertSame([], $this->findings($this->ocr(), $this->invoice(hsVerified: true)));
    }

    public function test_matching_but_unverified_hs_code_still_needs_review(): void
    {
        $this->assertSame(['hs_code' => 'review'], $this->findings($this->ocr(), $this->invoice()));
    }

    public function test_missing_values_are_reported(): void
    {
        $ocr = $this->ocr(['quantity' => null, 'incoterms' => null, 'seller' => ['name' => 'CV Batam Sejahtera']]);
        $findings = $this->findings($ocr, $this->invoice(hsVerified: true));

        foreach (['incoterms', 'exporter_address', 'exporter_email', 'exporter_identity'] as $key) {
            $this->assertSame('failed', $findings[$key] ?? null, $key);
        }
        // OCR of an image may simply have missed the value.
        $this->assertSame('review', $this->findings($ocr, null, false)['incoterms']);
    }

    public function test_different_values_need_a_decision(): void
    {
        $ocr = $this->ocr(['buyer' => ['name' => 'Other Buyer', 'address' => '21 Raffles Place, Singapore'], 'consignee' => null, 'unit' => 'BOX']);

        $this->assertSame(
            ['buyer_name' => 'review', 'unit' => 'review'],
            $this->findings($ocr, $this->invoice(hsVerified: true))
        );
    }

    public function test_implausible_values_and_wrong_calculations_are_reported(): void
    {
        // Values of commercial_invoice_filled_example.docx.
        $findings = $this->findings($this->ocr([
            'hs_code' => '20', 'unit' => '5', 'incoterms' => 'ambatukam', 'port_of_loading' => '20', 'payment_method' => 'QRIS',
            'quantity' => 10.0, 'unit_price' => 20000.0,
            'line_items' => [['quantity' => 10.0, 'unit_price' => 20000.0, 'total' => 20.0]],
            'subtotal' => 100000.0, 'discount' => 20000.0, 'grand_total' => 90000.0,
        ]));

        foreach (['hs_code', 'unit', 'incoterms', 'port_of_loading', 'item_total_0', 'subtotal', 'grand_total'] as $key) {
            $this->assertSame('failed', $findings[$key] ?? null, $key);
        }
        $this->assertSame('review', $findings['payment_method']);
    }

    public function test_rounded_unit_price_is_not_a_calculation_error(): void
    {
        $ocr = $this->ocr([
            'quantity' => 1000.0, 'unit_price' => 0.13,
            'line_items' => [['quantity' => 1000.0, 'unit_price' => 0.13, 'total' => 125.0]],
            'subtotal' => 125.0, 'grand_total' => 125.0,
        ]);

        $this->assertSame([], $this->findings($ocr, $this->invoice(data: ['quantity' => 1000, 'unit_price' => 0.125], hsVerified: true)));
    }

    public function test_upload_is_compared_with_the_selected_invoice(): void
    {
        $invoice = $this->invoice();
        Http::fake(['*/ocr/extract/batch' => Http::response([
            ['source_file' => 'a.docx', 'document_type' => 'commercial_invoice', 'fields' => $this->ocr(['quantity' => 90.0]), 'validation_errors' => []],
            ['source_file' => 'b.docx', 'document_type' => 'packing_list', 'fields' => [], 'validation_errors' => []],
        ])]);

        $this->actingAs($this->user)->get(route('screenings.upload', ['document' => $invoice->id]))
            ->assertOk()->assertSee($invoice->id)->assertDontSee('Compare with an invoice');

        $this->postJson(route('screenings.upload.start'), [
            'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')],
            'document_id' => $invoice->id,
        ])->assertOk();

        $this->get(route('screenings.processing'))->assertOk();
        $this->get(route('screenings.validation'))
            ->assertOk()
            ->assertSee('Compared with invoice INV-1')
            ->assertSee('data-check="quantity" data-status="review"', false)
            ->assertSee('data-check="buyer_name" data-status="passed"', false)
            ->assertSee('has not been validated')
            ->assertDontSee('The invoice number is different.')
            ->assertSee(route('documents.edit', $invoice->id), false);

        $invoice->update(['data' => array_merge($invoice->data, ['invoice_number' => 'INV-2'])]);
        $this->get(route('screenings.validation'))->assertSee('The invoice number is different.');

        // Correcting the invoice in MAXPORT is enough; no second upload is needed.
        $invoice->update(['data' => array_merge($invoice->data, ['quantity' => 90])]);
        $this->get(route('screenings.validation'))->assertSee('data-check="quantity" data-status="passed"', false);
    }

    public function test_invoice_is_found_by_its_number(): void
    {
        $this->invoice(User::factory()->create());
        $upload = function (string $number) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*/ocr/extract/batch' => Http::response([
                ['document_type' => 'commercial_invoice', 'fields' => $this->ocr(['invoice_number' => $number])],
            ])]);
            $this->actingAs($this->user)->postJson(route('screenings.upload.start'), [
                'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
            ])->assertOk();

            return $this->get(route('screenings.validation'))->assertOk();
        };

        // Only another user has this number.
        $upload('INV-1')->assertViewHas('document', null)->assertSee('the contents were not compared');

        $own = $this->invoice();
        $upload('INV-1')->assertViewHas('document', fn ($document) => $document?->id === $own->id);
        $upload('INV-9')->assertViewHas('document', null);
    }

    public function test_landing_page_shows_the_latest_screening(): void
    {
        $this->actingAs($this->user)->get(route('screenings.index'))
            ->assertOk()
            ->assertViewHas('stats', ['submitted' => 0, 'successful' => 0, 'attention' => 0, 'status' => 'Not Started'])
            ->assertSee('No product selected')
            ->assertDontSee('PT Maju Ekspor Indonesia');

        $invoice = $this->invoice(hsVerified: true);
        $read = ['document_type' => 'commercial_invoice', 'fields' => $this->ocr()];
        $this->withSession([
            'screening_document_id' => $invoice->id,
            'screening_filenames' => ['a.docx', 'b.docx', 'c.png'],
            'screening_results' => [
                $read,
                ['document_type' => 'commercial_invoice', 'fields' => $this->ocr(['incoterms' => 'XXX'])],
                ['document_type' => 'unknown', 'fields' => [], 'raw_text' => ''],
            ],
        ])->get(route('screenings.index'))
            ->assertOk()
            ->assertViewHas('stats', ['submitted' => 3, 'successful' => 2, 'attention' => 2, 'status' => 'Needs Correction'])
            ->assertSee('Electric Kettle')
            ->assertSee('CV Batam Sejahtera')
            ->assertSee('Marina Trading Pte Ltd')
            ->assertDontSee('Needs Verification');

        $this->withSession(['screening_filenames' => ['a.docx'], 'screening_results' => [$read]])
            ->get(route('screenings.index'))
            ->assertViewHas('stats', ['submitted' => 1, 'successful' => 1, 'attention' => 0, 'status' => 'Passed']);
    }

    public function test_other_users_invoice_cannot_be_selected(): void
    {
        Http::fake();
        $foreign = $this->invoice(User::factory()->create());

        $this->actingAs($this->user)->get(route('screenings.upload', ['document' => $foreign->id]))
            ->assertOk()->assertDontSee($foreign->id);
        $this->postJson(route('screenings.upload.start'), [
            'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
            'document_id' => $foreign->id,
        ])->assertStatus(422)->assertJsonValidationErrors('document_id');

        Http::assertNothingSent();
    }
}
