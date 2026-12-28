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

class DocumentInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'filesystems.documents_disk' => 'local',
        ]);
        Storage::fake('local');
        $this->seed(ProductCatalogSeeder::class);
        $this->user = User::factory()->create();
    }

    // ---- helpers -------------------------------------------------------

    private function makeCase(?User $owner = null, array $overrides = []): ProductExportCase
    {
        $product = ProductCatalogItem::where('slug', 'electric-kettle')->firstOrFail();

        return ProductExportCase::create(array_merge([
            'user_id' => ($owner ?? $this->user)->id,
            'product_id' => $product->id,
            'product_name' => 'Electric Kettle',
            'product_description' => 'Portable electric kettle for heating water.',
            'technical_answers' => ['heating_source' => 'electric'],
            'exporter_information' => [
                'business_name' => 'CV Batam Sejahtera',
                'business_address' => "Jl. Industri 12\nBatam",
                'identity_type' => 'NIB',
                'identity_number' => '1234567890123',
                'contact_email' => 'export@batam.example',
                'contact_phone' => '+62 812 0000 0000',
            ],
            'shipment_information' => [
                'quantity' => 100, 'quantity_unit' => 'PCS', 'unit_price' => 12.5, 'currency' => 'USD',
                'buyer_unknown' => false, 'buyer_name' => 'Marina Trading Pte Ltd',
                'buyer_address' => '21 Raffles Place, Singapore', 'incoterm' => 'FOB',
                'incoterm_place' => 'Batam', 'payment_method' => 'TT',
            ],
            'classification_result' => [
                'status' => 'candidate_unverified', 'hs_code_8' => null,
                'hs_code_8_candidate' => '85167910', 'review_required' => true,
            ],
            'status' => 'completed', 'current_step' => 6, 'classified_at' => now(),
        ], $overrides));
    }

    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'invoice_number' => 'INV-TEST-0001', 'invoice_date' => '2026-12-01', 'reference_number' => 'PO-77',
            'currency' => 'USD',
            'exporter_name' => 'CV Batam Sejahtera', 'exporter_address' => 'Jl. Industri 12, Batam',
            'exporter_email' => 'export@batam.example', 'exporter_phone' => '+62 812 0000 0000',
            'exporter_nib' => '1234567890123', 'exporter_npwp' => '',
            'buyer_name' => 'Marina Trading Pte Ltd', 'buyer_address' => '21 Raffles Place, Singapore',
            'consignee_name' => '', 'consignee_address' => '',
            'product_name' => 'Electric Kettle', 'product_description' => 'Portable electric kettle',
            'hs_code' => '85167910', 'country_of_origin' => 'Indonesia',
            'quantity' => 100, 'unit' => 'PCS', 'unit_price' => 12.5,
            'incoterms' => 'FOB', 'named_place' => 'Batam', 'payment_method' => 'TT',
            'payment_terms' => '', 'port_of_loading' => '', 'port_of_destination' => '',
            'discount' => '', 'additional_charges' => '', 'freight' => '', 'insurance' => '',
        ], $overrides);
    }

    private function docxXml(ExportDocument $document): string
    {
        $zip = new ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('local')->path($document->file_path)) === true);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        return $xml;
    }

    private function createDocument(?ProductExportCase $case = null, array $input = []): ExportDocument
    {
        $case ??= $this->makeCase();
        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput($input))
            ->assertSessionHasNoErrors();

        return ExportDocument::firstOrFail();
    }

    // ---- access & listing ---------------------------------------------

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('documents.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_identified_product_sees_message_and_button_back_to_identification(): void
    {
        $this->actingAs($this->user)->get(route('documents.index'))
            ->assertOk()
            ->assertSee('do not have any identified product')
            ->assertSee(route('products.create'), false)
            ->assertSee('Go to Product Identification');
    }

    public function test_only_own_completed_products_are_listed(): void
    {
        $this->makeCase(null, ['product_name' => 'My Completed Product']);
        $this->makeCase(null, ['product_name' => 'My Draft Product', 'status' => 'draft']);
        $this->makeCase(User::factory()->create(), ['product_name' => 'Someone Elses Product']);

        $this->actingAs($this->user)->get(route('documents.index'))
            ->assertOk()
            ->assertSee('My Completed Product')
            ->assertDontSee('My Draft Product')
            ->assertDontSee('Someone Elses Product');
    }

    public function test_type_page_lists_all_four_documents_and_none_is_coming_soon(): void
    {
        $case = $this->makeCase();

        // PEB Draft is implemented now, so the four supported documents can all be created.
        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('Commercial Invoice')
            ->assertSee('Packing List')
            ->assertSee('Shipping Instruction')
            ->assertSee('PEB Draft')
            ->assertSee(route('documents.create', [$case->id, 'peb_draft']), false);
    }

    public function test_user_cannot_use_another_users_product(): void
    {
        $case = $this->makeCase(User::factory()->create());

        $this->actingAs($this->user)->get(route('documents.types', $case->id))->assertNotFound();
        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'commercial_invoice']))->assertNotFound();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput())->assertNotFound();
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_draft_identification_cannot_be_used(): void
    {
        $case = $this->makeCase(null, ['status' => 'draft']);

        $this->actingAs($this->user)->get(route('documents.types', $case->id))->assertNotFound();
    }

    public function test_unimplemented_document_types_return_404(): void
    {
        $case = $this->makeCase();

        // All four supported types are implemented; an unknown type is still rejected.
        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'peb_draft']))->assertOk();
        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'does_not_exist']))->assertNotFound();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'does_not_exist']), $this->validInput())->assertNotFound();
        $this->assertSame(0, ExportDocument::count());
    }

    // ---- prefill -------------------------------------------------------

    public function test_form_is_prefilled_from_identification_data_and_warns_about_unverified_hs(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'commercial_invoice']))
            ->assertOk()
            ->assertSee('CV Batam Sejahtera')
            ->assertSee('1234567890123')
            ->assertSee('Marina Trading Pte Ltd')
            ->assertSee('85167910')
            ->assertSee('has not been verified');
    }

    public function test_unknown_buyer_leaves_buyer_fields_empty_for_manual_input(): void
    {
        $case = $this->makeCase(null, ['shipment_information' => [
            'quantity' => 5, 'quantity_unit' => 'PCS', 'unit_price' => 1, 'currency' => 'USD',
            'buyer_unknown' => true, 'buyer_name' => null, 'buyer_address' => null,
            'incoterm' => 'FOB', 'incoterm_place' => 'Batam', 'payment_method' => 'TT',
        ]]);

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'commercial_invoice']))
            ->assertOk()
            ->assertDontSee('Marina Trading')
            ->assertSee('name="buyer_name"', false);
    }

    // ---- validation ----------------------------------------------------

    public function test_missing_required_fields_are_rejected(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput([
                'buyer_name' => '', 'buyer_address' => '', 'quantity' => '', 'incoterms' => '',
            ]))
            ->assertSessionHasErrors(['buyer_name', 'buyer_address', 'quantity', 'incoterms']);

        $this->assertSame(0, ExportDocument::count());
    }

    public function test_either_nib_or_npwp_is_required(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput(['exporter_nib' => '', 'exporter_npwp' => '']))
            ->assertSessionHasErrors(['exporter_nib', 'exporter_npwp']);
    }

    public function test_hs_code_must_be_eight_digits_when_given(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput(['hs_code' => '8516']))
            ->assertSessionHasErrors('hs_code');
    }

    public function test_discount_larger_than_total_is_rejected(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput(['discount' => 99999]))
            ->assertSessionHasErrors('discount');
        $this->assertSame(0, ExportDocument::count());
    }

    // ---- generation ----------------------------------------------------

    public function test_valid_submission_stores_document_snapshot_and_docx_file(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput())
            ->assertSessionHasNoErrors();

        $document = ExportDocument::firstOrFail();
        $this->assertSame($this->user->id, $document->user_id);
        $this->assertSame($case->id, $document->product_export_case_id);
        $this->assertSame('commercial_invoice', $document->document_type);
        $this->assertSame('INV-TEST-0001', $document->document_number);
        $this->assertSame('generated', $document->status);
        $this->assertSame('docx', $document->file_format);
        $this->assertSame(1, $document->revision);
        $this->assertGreaterThan(0, $document->file_size);
        Storage::disk('local')->assertExists($document->file_path);
        // snapshot = copy of Maya's payload
        $this->assertSame('85167910', $document->source_snapshot['product']['hs_code_8_candidate']);
        $this->assertSame($case->id, $document->source_snapshot['product_case_id']);
    }

    public function test_docx_contains_data_totals_and_hs_warning_without_leftover_placeholders(): void
    {
        $document = $this->createDocument(null, [
            'buyer_name' => 'Marina & Sons "Trading"', 'discount' => 5, 'additional_charges' => 2, 'freight' => 10, 'insurance' => 3,
        ]);
        $xml = $this->docxXml($document);

        $this->assertStringContainsString('CV Batam Sejahtera', $xml);
        $this->assertStringContainsString('Marina &amp; Sons &quot;Trading&quot;', $xml);
        $this->assertStringContainsString('85167910 *', $xml);
        $this->assertStringContainsString('has NOT been verified', $xml);
        // 100 x 12.50 = 1,250.00 ; 1250 - 5 + 2 + 10 + 3 = 1,260.00
        $this->assertStringContainsString('USD 1,250.00', $xml);
        $this->assertStringContainsString('USD 1,260.00', $xml);
        $this->assertStringNotContainsString('${', $xml);
    }

    public function test_verified_hs_code_has_no_warning(): void
    {
        $case = $this->makeCase(null, ['classification_result' => [
            'status' => 'reviewed', 'hs_code_8' => '85167910', 'hs_code_8_candidate' => '85167910', 'review_required' => false,
        ]]);
        $document = $this->createDocument($case);
        $xml = $this->docxXml($document);

        $this->assertStringNotContainsString('has NOT been verified', $xml);
        $this->assertStringNotContainsString('85167910 *', $xml);
    }

    // ---- preview / download / edit / ownership ------------------------

    public function test_owner_can_preview_and_download_the_docx(): void
    {
        $document = $this->createDocument();

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertOk()->assertSee('INV-TEST-0001')->assertSee('1,250.00')->assertSee('Download DOCX');

        $response = $this->actingAs($this->user)->get(route('documents.download', $document->id));
        $response->assertOk();
        $this->assertStringContainsString('.docx', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('commercial-invoice-inv-test-0001', $response->headers->get('content-disposition'));
    }

    public function test_other_users_cannot_view_edit_update_or_download_the_document(): void
    {
        $document = $this->createDocument();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('documents.show', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.edit', $document->id))->assertNotFound();
        $this->actingAs($intruder)->put(route('documents.update', $document->id), $this->validInput())->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.download', $document->id))->assertNotFound();
    }

    public function test_history_only_lists_own_documents(): void
    {
        $mine = $this->createDocument();
        $otherUser = User::factory()->create();
        ExportDocument::create([
            'user_id' => $otherUser->id, 'product_export_case_id' => $this->makeCase($otherUser)->id,
            'document_type' => 'commercial_invoice', 'document_number' => 'INV-OTHER-9999',
            'status' => 'generated', 'data' => ['x' => 1], 'source_snapshot' => ['y' => 2],
        ]);

        $this->actingAs($this->user)->get(route('documents.index'))
            ->assertOk()->assertSee($mine->document_number)->assertDontSee('INV-OTHER-9999');
    }

    public function test_editing_regenerates_the_file_and_does_not_touch_identification_data(): void
    {
        $case = $this->makeCase();
        $before = $case->fresh()->only(['product_name', 'exporter_information', 'shipment_information', 'classification_result']);
        $document = $this->createDocument($case);

        $this->actingAs($this->user)->get(route('documents.edit', $document->id))
            ->assertOk()->assertSee('Marina Trading Pte Ltd');

        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->validInput(['buyer_name' => 'New Buyer Co', 'quantity' => 200]))
            ->assertSessionHasNoErrors()->assertRedirect(route('documents.show', $document->id));

        $document->refresh();
        $this->assertSame(2, $document->revision);
        $this->assertSame('New Buyer Co', $document->data['buyer_name']);
        $xml = $this->docxXml($document);
        $this->assertStringContainsString('New Buyer Co', $xml);
        $this->assertStringContainsString('USD 2,500.00', $xml);

        // Maya's data is unchanged
        $this->assertSame($before, $case->fresh()->only(['product_name', 'exporter_information', 'shipment_information', 'classification_result']));
        $this->assertSame(1, ExportDocument::count());
    }

    public function test_sensitive_document_data_is_encrypted_in_the_database(): void
    {
        $document = $this->createDocument();
        $raw = \DB::table('export_documents')->where('id', $document->id)->value('data');

        $this->assertStringNotContainsString('Marina Trading', $raw);
    }

    // ---- draft / preview / completion (editor v2) ---------------------

    public function test_save_draft_accepts_missing_fields_and_creates_no_file(): void
    {
        $case = $this->makeCase();

        $response = $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), [
                'action' => 'draft', 'exporter_name' => 'CV Batam Sejahtera', 'product_name' => 'Electric Kettle',
            ]);
        $response->assertSessionHasNoErrors();

        $document = ExportDocument::firstOrFail();
        $response->assertRedirect(route('documents.edit', $document->id));
        $this->assertSame('draft', $document->status);
        $this->assertNull($document->file_path);
        $this->assertSame('CV Batam Sejahtera', $document->data['exporter_name']);
        $this->assertNull($document->document_number);
    }

    public function test_draft_still_checks_the_format_of_what_is_typed(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), ['action' => 'draft', 'hs_code' => '12', 'quantity' => 'abc'])
            ->assertSessionHasErrors(['hs_code', 'quantity']);
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_preview_action_saves_a_draft_and_shows_the_paper_with_todo_markers(): void
    {
        $case = $this->makeCase();

        $response = $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput([
                'action' => 'preview', 'buyer_name' => '', 'buyer_address' => '',
            ]));

        $document = ExportDocument::firstOrFail();
        $response->assertRedirect(route('documents.show', $document->id));
        $this->assertSame('draft', $document->status);

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertOk()
            ->assertSee('COMMERCIAL INVOICE')
            ->assertSee('Buyer information to be completed')
            ->assertSee('has NOT been verified')
            ->assertDontSee('Download DOCX');
    }

    public function test_draft_cannot_be_downloaded(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), ['action' => 'draft', 'product_name' => 'x']);
        $document = ExportDocument::firstOrFail();

        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertNotFound();
    }

    public function test_generate_from_preview_works_once_the_draft_is_complete(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput(['action' => 'preview']));
        $document = ExportDocument::firstOrFail();
        $this->assertSame('draft', $document->status);

        $this->actingAs($this->user)->post(route('documents.generate', $document->id))
            ->assertRedirect(route('documents.show', $document->id));

        $document->refresh();
        $this->assertSame('generated', $document->status);
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_generate_from_preview_is_refused_when_data_is_incomplete(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), ['action' => 'draft', 'product_name' => 'x']);
        $document = ExportDocument::firstOrFail();

        $this->actingAs($this->user)->post(route('documents.generate', $document->id))
            ->assertRedirect(route('documents.edit', $document->id))
            ->assertSessionHasErrors('buyer_name');

        $this->assertSame('draft', $document->fresh()->status);
        $this->assertNull($document->fresh()->file_path);
    }

    public function test_draft_with_discount_above_total_can_be_saved_but_cannot_be_generated(): void
    {
        $document = $this->createDocument(input: ['action' => 'draft', 'discount' => 2000]);

        $this->assertSame('draft', $document->status);
        $this->actingAs($this->user)
            ->post(route('documents.generate', $document->id))
            ->assertRedirect(route('documents.edit', $document->id))
            ->assertSessionHasErrors('discount');

        $this->assertNull($document->fresh()->file_path);
    }

    public function test_other_user_cannot_generate_someone_elses_document(): void
    {
        $document = $this->createDocument();

        $this->actingAs(User::factory()->create())->post(route('documents.generate', $document->id))->assertNotFound();
    }

    public function test_saving_changes_as_draft_marks_a_generated_document_as_draft_and_blocks_download(): void
    {
        $document = $this->createDocument();

        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->validInput(['action' => 'draft', 'buyer_name' => 'Changed Buyer']))
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame('draft', $document->status);
        $this->assertSame(2, $document->revision);
        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertNotFound();
        $this->actingAs($this->user)->get(route('documents.show', $document->id))->assertSee('outdated');
    }

    public function test_completion_counts_required_fields_nib_or_npwp_and_consignee_pair(): void
    {
        $empty = \App\Services\Documents\DocumentDefinitions::completion('commercial_invoice', []);
        $this->assertFalse($empty['complete']);
        $this->assertContains('Buyer / Importer Name', $empty['missing']);
        $this->assertContains('NIB or NPWP', $empty['missing']);

        $full = \App\Services\Documents\DocumentDefinitions::completion('commercial_invoice', $this->validInput());
        $this->assertTrue($full['complete']);
        $this->assertSame(100, $full['percent']);

        $half = \App\Services\Documents\DocumentDefinitions::completion('commercial_invoice', $this->validInput(['consignee_name' => 'Someone']));
        $this->assertContains('Consignee Address', $half['missing']);
    }

    public function test_document_center_shows_summary_progress_and_counts(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('Selected export product')
            ->assertSee('Needs verification')
            ->assertSee('0 of 4 available document')
            ->assertSee('Not started');

        $this->createDocument($case);

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('1 of 4 available document')
            ->assertSee('25%')
            ->assertSee('Generated');
    }

    public function test_form_marks_auto_filled_and_manual_fields_and_remembers_them(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'commercial_invoice']))
            ->assertOk()->assertSee('Auto-filled')->assertSee('Manual entry')->assertSee('Completion');

        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput(['action' => 'draft']));
        $document = ExportDocument::firstOrFail();
        $autofilled = $document->source_snapshot['document_meta']['autofilled'];

        $this->assertContains('exporter_name', $autofilled);
        $this->assertContains('hs_code', $autofilled);
        $this->assertNotContains('invoice_number', $autofilled);
        $this->assertNotContains('country_of_origin', $autofilled);
    }

    public function test_preview_escapes_user_typed_html_in_every_field(): void
    {
        $case = $this->makeCase();
        $payload = '<script>alert(1)</script>';

        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->validInput([
            'action' => 'preview',
            'invoice_number' => $payload,
            'buyer_name' => '<b>Bold Buyer</b>',
            'product_description' => '<img src=x onerror=alert(2)>',
            'reference_number' => $payload,
        ]));

        $document = ExportDocument::firstOrFail();

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Bold Buyer</b>', false)
            ->assertDontSee('<img src=x onerror=alert(2)>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
