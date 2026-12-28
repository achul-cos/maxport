<?php

namespace Tests\Feature;

use App\Models\ExportDocument;
use App\Models\User;
use App\Services\Documents\DocumentDefinitions;
use Illuminate\Support\Facades\Storage;

/**
 * PEB Draft = data preparation sheet only (NOT an official customs document).
 * Covers: access, form, autofill (only real data), manual Country of Origin, validation, number parsing,
 * draft/edit, preview, DOCX generation and regeneration, HS warning, "not official" marker,
 * ownership, and that the product data is never changed.
 */
class DocumentPebDraftTest extends DocumentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    private function input(array $overrides = []): array
    {
        return array_merge([
            'action' => 'generate',
            'peb_reference_number' => 'PEBD-TEST-0001', 'peb_prepared_date' => '2026-12-01', 'customs_office' => '',
            'exporter_name' => 'CV Batam Sejahtera', 'exporter_address' => 'Jl. Industri 12, Batam',
            'exporter_nib' => '1234567890123', 'exporter_npwp' => '',
            'buyer_name' => 'Marina Trading Pte Ltd', 'buyer_address' => '21 Raffles Place, Singapore',
            'destination_country' => 'Singapore',
            'product_name' => 'Electric Kettle', 'goods_description' => 'Portable electric kettle',
            'hs_code' => '85167910', 'country_of_origin' => 'Indonesia', 'origin_region' => '',
            'quantity' => 100, 'unit' => 'PCS', 'net_weight_kg' => 250, 'gross_weight_kg' => 280,
            'number_of_packages' => 10, 'package_type' => 'karton',
            'currency' => 'USD', 'unit_price' => 12.5, 'fob_value' => '',
            'port_of_loading' => 'Batu Ampar, Batam', 'port_of_destination' => 'Singapore', 'export_date' => '2026-12-10',
            'transport_mode' => '', 'vessel_name' => '', 'voyage_number' => '', 'container_numbers' => '',
            'incoterms' => 'FOB', 'payment_method' => 'TT',
            'invoice_number' => '', 'invoice_date' => '', 'packing_list_number' => '', 'packing_list_date' => '',
            'export_permits' => '', 'foreign_exchange_bank' => '', 'additional_notes' => '',
        ], $overrides);
    }

    private function store(array $input = [], $case = null)
    {
        $case ??= $this->makeCase();

        return $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'peb_draft']), $this->input($input));
    }

    private function peb(): ExportDocument
    {
        return ExportDocument::where('document_type', 'peb_draft')->latest()->firstOrFail();
    }

    /** The <label> block of one form field, to check its "Auto-filled" / "Manual entry" badge. */
    private function labelOf(string $html, string $key): string
    {
        $this->assertMatchesRegularExpression('/<label for="'.$key.'">.*?<\/label>/s', $html);
        preg_match('/<label for="'.$key.'">(.*?)<\/label>/s', $html, $m);

        return $m[1];
    }

    // ---- access ----------------------------------------------------------

    public function test_guests_cannot_open_or_save_a_peb_draft(): void
    {
        $case = $this->makeCase();

        $this->get(route('documents.create', [$case->id, 'peb_draft']))->assertRedirect(route('login'));
        $this->post(route('documents.store', [$case->id, 'peb_draft']), $this->input())->assertRedirect(route('login'));
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_peb_draft_cannot_use_an_unfinished_or_foreign_identification(): void
    {
        $unfinished = $this->makeCase(null, ['status' => 'draft']);
        $foreign = $this->makeCase(User::factory()->create());

        foreach ([$unfinished, $foreign] as $case) {
            $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'peb_draft']))->assertNotFound();
            $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'peb_draft']), $this->input())->assertNotFound();
        }
        $this->assertSame(0, ExportDocument::count());
    }

    // ---- form & autofill ----------------------------------------------

    public function test_form_opens_with_not_official_marker_and_autofill_from_real_product_data(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'peb_draft']))
            ->assertOk()
            ->assertSee(DocumentDefinitions::PEB_MARKER)
            ->assertSee('CV Batam Sejahtera')
            ->assertSee('1234567890123')
            ->assertSee('Marina Trading Pte Ltd')
            ->assertSee('85167910')
            ->assertSee('value="250"', false)
            ->assertSee('value="280"', false)
            ->assertSee('Needs verification')
            ->assertSee('verify that they apply');
    }

    public function test_unknown_buyer_and_npwp_identity_are_prefilled_without_inventing_data(): void
    {
        $case = $this->makeCase(null, [
            'exporter_information' => [
                'business_name' => 'PT NPWP Only', 'business_address' => 'Batam',
                'identity_type' => 'NPWP', 'identity_number' => '01.234.567.8-901.000',
                'contact_email' => 'npwp@batam.example', 'contact_phone' => null,
            ],
            'shipment_information' => [
                'quantity' => 5, 'quantity_unit' => 'PCS', 'unit_price' => 1, 'currency' => 'USD',
                'net_weight_kg' => 5, 'gross_weight_kg' => 6, 'packaging_type' => 'karton',
                'buyer_unknown' => true, 'buyer_name' => null, 'buyer_address' => null,
                'incoterm' => 'FOB', 'incoterm_place' => 'Batam', 'payment_method' => 'TT',
            ],
        ]);

        $html = $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'peb_draft']))
            ->assertOk()
            ->assertDontSee('Marina Trading')
            ->assertSee('01.234.567.8-901.000')
            ->getContent();

        $this->assertMatchesRegularExpression('/id="exporter_nib"[^>]*value=""/', $html);
        $this->assertMatchesRegularExpression('/id="buyer_name"[^>]*value=""/', $html);
        $this->assertMatchesRegularExpression('/id="destination_country"[^>]*value=""/', $html);
        $this->assertStringContainsString('Manual entry', $this->labelOf($html, 'buyer_name'));
        $this->assertStringContainsString('Manual entry', $this->labelOf($html, 'destination_country'));
    }

    public function test_country_of_origin_is_not_auto_filled_and_is_shown_as_manual_entry(): void
    {
        $case = $this->makeCase();

        $html = $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'peb_draft']))
            ->assertOk()->getContent();

        // 1. Empty value: the exporter's country is never assumed to be the origin of the goods.
        $this->assertMatchesRegularExpression('/id="country_of_origin"[^>]*value=""/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="country_of_origin"[^>]*value="Indonesia"/', $html);

        // 2. Badge: Manual entry, not Auto-filled.
        $label = $this->labelOf($html, 'country_of_origin');
        $this->assertStringContainsString('Manual entry', $label);
        $this->assertStringNotContainsString('Auto-filled', $label);

        // Real product data is still marked Auto-filled.
        $this->assertStringContainsString('Auto-filled', $this->labelOf($html, 'exporter_name'));
    }

    public function test_country_of_origin_is_not_in_the_autofilled_list_of_the_saved_draft(): void
    {
        $this->store(['action' => 'draft', 'country_of_origin' => ''])->assertSessionHasNoErrors();
        $autofilled = $this->peb()->source_snapshot['document_meta']['autofilled'];

        $this->assertNotContains('country_of_origin', $autofilled);
        $this->assertNotContains('destination_country', $autofilled);
        $this->assertNotContains('peb_reference_number', $autofilled);
        $this->assertContains('exporter_name', $autofilled);
        $this->assertContains('hs_code', $autofilled);
    }

    public function test_commercial_invoice_country_of_origin_default_is_unchanged(): void
    {
        $case = $this->makeCase();

        // Only the PEB Draft changed; the existing invoice behaviour is kept.
        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'commercial_invoice']))
            ->assertOk()->assertSee('value="Indonesia"', false);
    }

    public function test_supporting_invoice_and_packing_list_numbers_are_taken_from_the_same_product(): void
    {
        $case = $this->makeCase();
        foreach (['commercial_invoice' => 'INV-PEB-77', 'packing_list' => 'PL-PEB-88'] as $type => $number) {
            ExportDocument::create([
                'user_id' => $this->user->id, 'product_export_case_id' => $case->id, 'document_type' => $type,
                'document_number' => $number, 'document_date' => '2026-12-02', 'status' => 'draft',
                'data' => ['x' => 1], 'source_snapshot' => ['y' => 2],
            ]);
        }

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'peb_draft']))
            ->assertOk()->assertSee('INV-PEB-77')->assertSee('PL-PEB-88')->assertSee('2026-12-02');
    }

    // ---- validation ----------------------------------------------------

    public function test_country_of_origin_is_required_to_generate_docx(): void
    {
        $this->store(['country_of_origin' => ''])->assertSessionHasErrors(['country_of_origin']);
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_required_fields_and_cross_field_rules_are_checked_on_generate(): void
    {
        $this->store([
            'destination_country' => '', 'port_of_loading' => '', 'exporter_nib' => '', 'exporter_npwp' => '',
            'gross_weight_kg' => 100, 'hs_code' => '8516',
        ])->assertSessionHasErrors(['destination_country', 'port_of_loading', 'exporter_nib', 'gross_weight_kg', 'hs_code']);

        $this->store(['export_date' => '2026-11-01'])->assertSessionHasErrors(['export_date']);
        $this->store(['package_type' => 'not-a-type', 'incoterms' => 'XYZ'])->assertSessionHasErrors(['package_type', 'incoterms']);
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_numbers_are_normalized_and_ambiguous_numbers_are_rejected(): void
    {
        // "1.000" could mean one thousand or one: rejected with a clear message, nothing saved.
        $this->store(['quantity' => '1.000'])->assertSessionHasErrors(['quantity']);
        $this->assertSame(0, ExportDocument::count());

        // Decimal comma and thousand groups are read safely.
        $this->store(['unit_price' => '12,5', 'quantity' => '1.000.000', 'action' => 'draft'])->assertSessionHasNoErrors();
        $data = $this->peb()->data;
        $this->assertEquals(12.5, (float) $data['unit_price']);
        $this->assertEquals(1000000, (float) $data['quantity']);
    }

    public function test_draft_can_be_saved_incomplete_without_a_file(): void
    {
        $this->store(['action' => 'draft', 'country_of_origin' => '', 'destination_country' => '', 'port_of_loading' => ''])
            ->assertSessionHasNoErrors();

        $document = $this->peb();
        $this->assertSame('draft', $document->status);
        $this->assertNull($document->file_path);
        $this->assertSame('PEBD-TEST-0001', $document->document_number);
    }

    // ---- edit, preview, DOCX --------------------------------------------

    public function test_draft_can_be_edited_and_manual_country_of_origin_is_kept(): void
    {
        $this->store(['action' => 'draft', 'country_of_origin' => ''])->assertSessionHasNoErrors();
        $document = $this->peb();

        $this->actingAs($this->user)->get(route('documents.edit', $document->id))->assertOk()->assertSee('PEBD-TEST-0001');

        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->input(['action' => 'draft', 'country_of_origin' => 'Malaysia']))
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame('Malaysia', $document->data['country_of_origin']);
        $this->assertSame('draft', $document->status);
        $this->assertSame(2, $document->revision);
    }

    public function test_preview_shows_placeholder_when_country_of_origin_is_empty(): void
    {
        $this->store(['action' => 'preview', 'country_of_origin' => ''])->assertSessionHasNoErrors();

        $this->actingAs($this->user)->get(route('documents.show', $this->peb()->id))
            ->assertOk()
            ->assertSee('[Country of origin to be completed]')
            ->assertSee(DocumentDefinitions::PEB_MARKER);
    }

    public function test_generate_from_preview_validates_the_saved_draft_first(): void
    {
        $this->store(['action' => 'preview', 'country_of_origin' => ''])->assertSessionHasNoErrors();
        $document = $this->peb();

        // Incomplete saved draft: back to the editor with the error, no file is created.
        $this->actingAs($this->user)->post(route('documents.generate', $document->id))
            ->assertRedirect(route('documents.edit', $document->id))
            ->assertSessionHasErrors(['country_of_origin']);
        $this->assertSame('draft', $document->fresh()->status);
        $this->assertNull($document->fresh()->file_path);

        // Completed: generated from the preview page.
        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->input(['action' => 'preview', 'country_of_origin' => 'Indonesia']))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->user)->post(route('documents.generate', $document->id))
            ->assertRedirect(route('documents.show', $document->id));
        $this->assertSame('generated', $document->fresh()->status);
        Storage::disk('local')->assertExists($document->fresh()->file_path);
    }

    public function test_generated_docx_contains_marker_manual_origin_and_hs_warning(): void
    {
        $this->store(['country_of_origin' => 'Malaysia'])->assertSessionHasNoErrors();
        $document = $this->peb();

        $this->assertSame('generated', $document->status);
        $this->assertTrue(Storage::disk('local')->exists($document->file_path));

        $xml = $this->docxXml($document);
        $this->assertStringContainsString(DocumentDefinitions::PEB_MARKER, $xml);
        $this->assertStringContainsString('Malaysia', $xml);
        $this->assertStringContainsString('85167910 *', $xml);
        $this->assertStringContainsString('has NOT been verified', $xml);
        $this->assertStringContainsString('PEBD-TEST-0001', $xml);
        $this->assertStringNotContainsString('${', $xml);

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertOk()->assertSee('Malaysia')->assertSee('has NOT been verified', false);

        $this->actingAs($this->user)->get(route('documents.download', $document->id))
            ->assertOk()->assertDownload('peb-draft-pemberitahuan-ekspor-barang-pebd-test-0001.docx');
    }

    public function test_editing_a_generated_peb_makes_the_docx_outdated_until_it_is_generated_again(): void
    {
        $this->store()->assertSessionHasNoErrors();
        $document = $this->peb();
        $this->assertSame('generated', $document->status);

        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->input(['action' => 'draft', 'destination_country' => 'Malaysia']))
            ->assertSessionHasNoErrors();
        $document->refresh();
        $this->assertSame('draft', $document->status);
        $this->assertNotNull($document->file_path);

        // The old file is not offered as the current DOCX.
        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertNotFound();
        $this->actingAs($this->user)->get(route('documents.show', $document->id))->assertOk()->assertSee('outdated');
        $this->actingAs($this->user)->get(route('documents.history'))->assertOk()->assertSee('Needs new DOCX');

        $this->actingAs($this->user)->post(route('documents.generate', $document->id))
            ->assertRedirect(route('documents.show', $document->id));
        $document->refresh();
        $this->assertSame('generated', $document->status);
        $this->assertStringContainsString('Malaysia', $this->docxXml($document));
    }

    public function test_verified_hs_code_has_no_warning_in_docx(): void
    {
        $case = $this->makeCase(null, ['classification_result' => [
            'status' => 'verified', 'hs_code_8' => '85167910', 'hs_code_8_candidate' => '85167910', 'review_required' => false,
        ]]);
        $this->store([], $case)->assertSessionHasNoErrors();

        $xml = $this->docxXml($this->peb());
        $this->assertStringNotContainsString('has NOT been verified', $xml);
        $this->assertStringContainsString(DocumentDefinitions::PEB_MARKER, $xml);
    }

    public function test_peb_draft_does_not_change_product_identification_data(): void
    {
        $case = $this->makeCase();
        $before = $case->fresh()->only(['product_name', 'exporter_information', 'shipment_information', 'classification_result']);

        $this->store(['country_of_origin' => 'Malaysia', 'buyer_name' => 'Changed Buyer'], $case)->assertSessionHasNoErrors();

        $this->assertEquals($before, $case->fresh()->only(['product_name', 'exporter_information', 'shipment_information', 'classification_result']));
    }

    public function test_other_users_cannot_open_or_change_a_peb_draft(): void
    {
        $this->store()->assertSessionHasNoErrors();
        $document = $this->peb();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('documents.show', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.edit', $document->id))->assertNotFound();
        $this->actingAs($intruder)->put(route('documents.update', $document->id), $this->input())->assertNotFound();
        $this->actingAs($intruder)->post(route('documents.generate', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.download', $document->id))->assertNotFound();
    }
}
