<?php

namespace Tests\Feature;

use App\Models\ExportDocument;
use App\Models\ProductExportCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Document History (export_documents only, not the classification history) and the
 * file-state handling / statistics shared with the Document Center.
 */
class DocumentHistoryTest extends DocumentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    private function invoiceInput(array $overrides = []): array
    {
        return array_merge([
            'invoice_number' => 'INV-HIST-0001', 'invoice_date' => '2026-12-01', 'reference_number' => '',
            'currency' => 'USD',
            'exporter_name' => 'CV Batam Sejahtera', 'exporter_address' => 'Jl. Industri 12, Batam',
            'exporter_email' => 'export@batam.example', 'exporter_phone' => '',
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

    /** A Commercial Invoice generated through the real flow, so its DOCX really exists on the fake disk. */
    private function generatedInvoice(?ProductExportCase $case = null, string $number = 'INV-HIST-0001'): ExportDocument
    {
        $case ??= $this->makeCase();
        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'commercial_invoice']), $this->invoiceInput(['invoice_number' => $number]))
            ->assertSessionHasNoErrors();

        $document = ExportDocument::where('document_number', $number)->firstOrFail();
        $this->assertSame('generated', $document->status);
        Storage::disk('local')->assertExists($document->file_path);

        return $document;
    }

    private function draft(ProductExportCase $case, string $type, string $number, ?User $owner = null): ExportDocument
    {
        return ExportDocument::create([
            'user_id' => ($owner ?? $this->user)->id, 'product_export_case_id' => $case->id, 'document_type' => $type,
            'document_number' => $number, 'status' => 'draft', 'data' => ['x' => 1], 'source_snapshot' => ['y' => 2],
        ]);
    }

    // ---- list, search, filters -------------------------------------------

    public function test_history_lists_every_document_type_of_the_user_only(): void
    {
        $case = $this->makeCase();
        $this->generatedInvoice($case);
        $this->draft($case, 'packing_list', 'PL-HIST-0001');
        $this->draft($case, 'shipping_instruction', 'SI-HIST-0001');
        $this->draft($case, 'peb_draft', 'PEBD-HIST-0001');
        $other = User::factory()->create();
        $this->draft($this->makeCase($other, ['product_name' => 'Foreign Product']), 'commercial_invoice', 'INV-OTHER-0001', $other);

        $this->actingAs($this->user)->get(route('documents.history'))
            ->assertOk()
            ->assertSee('Documents (4)')
            ->assertSee('INV-HIST-0001')->assertSee('PL-HIST-0001')->assertSee('SI-HIST-0001')->assertSee('PEBD-HIST-0001')
            ->assertSee('Commercial Invoice')->assertSee('Packing List')->assertSee('Shipping Instruction')->assertSee('PEB Draft')
            ->assertSee('Electric Kettle')
            ->assertDontSee('INV-OTHER-0001')->assertDontSee('Foreign Product');
    }

    public function test_guests_cannot_open_the_history(): void
    {
        $this->get(route('documents.history'))->assertRedirect(route('login'));
    }

    public function test_search_and_filters_work_and_bad_values_are_ignored(): void
    {
        $kettle = $this->makeCase();
        $fan = $this->makeCase(null, ['product_name' => 'Desk Fan']);
        $this->draft($kettle, 'commercial_invoice', 'INV-KETTLE-1');
        $this->draft($kettle, 'peb_draft', 'PEBD-KETTLE-1');
        $this->draft($fan, 'packing_list', 'PL-FAN-1');

        $this->actingAs($this->user)->get(route('documents.history', ['q' => 'fan']))
            ->assertOk()->assertSee('PL-FAN-1')->assertDontSee('INV-KETTLE-1')->assertDontSee('PEBD-KETTLE-1');
        $this->actingAs($this->user)->get(route('documents.history', ['q' => 'pebd-kettle']))
            ->assertOk()->assertSee('PEBD-KETTLE-1')->assertDontSee('INV-KETTLE-1');
        $this->actingAs($this->user)->get(route('documents.history', ['type' => 'peb_draft']))
            ->assertOk()->assertSee('PEBD-KETTLE-1')->assertDontSee('PL-FAN-1');
        $this->actingAs($this->user)->get(route('documents.history', ['product' => $fan->id]))
            ->assertOk()->assertSee('PL-FAN-1')->assertDontSee('INV-KETTLE-1');
        $this->actingAs($this->user)->get(route('documents.history', ['status' => 'generated']))
            ->assertOk()->assertSee('No documents match');
        // LIKE wildcards are escaped: "%" must not match everything.
        $this->actingAs($this->user)->get(route('documents.history', ['q' => '%']))
            ->assertOk()->assertSee('No documents match');
        // Unknown or malformed values are ignored instead of breaking the page.
        $this->actingAs($this->user)->get(route('documents.history', ['type' => 'nope', 'status' => ['x'], 'product' => 'not-a-uuid']))
            ->assertOk()->assertSee('Documents (3)');
    }

    // ---- preview, download, file states -----------------------------------

    public function test_generated_document_offers_preview_and_working_download(): void
    {
        $document = $this->generatedInvoice();

        $this->actingAs($this->user)->get(route('documents.history'))
            ->assertOk()
            ->assertSee('DOCX available')
            ->assertSee(route('documents.show', $document->id), false)
            ->assertSee(route('documents.download', $document->id), false);

        $this->actingAs($this->user)->get(route('documents.show', $document->id))->assertOk();
        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertOk()->assertDownload();
    }

    public function test_draft_without_file_is_listed_without_a_download_button(): void
    {
        $document = $this->draft($this->makeCase(), 'peb_draft', 'PEBD-NOFILE-1');

        $this->actingAs($this->user)->get(route('documents.history'))
            ->assertOk()
            ->assertSee('PEBD-NOFILE-1')
            ->assertSee('No DOCX yet')
            ->assertSee(route('documents.edit', $document->id), false)
            ->assertDontSee(route('documents.download', $document->id), false);

        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertNotFound();
    }

    public function test_missing_file_is_reported_safely_and_the_record_is_kept(): void
    {
        $document = $this->generatedInvoice();
        Storage::disk('local')->delete($document->file_path);

        $this->actingAs($this->user)->get(route('documents.history'))
            ->assertOk()
            ->assertSee('INV-HIST-0001')
            ->assertSee('File missing')
            ->assertDontSee(route('documents.download', $document->id), false);

        $this->actingAs($this->user)->from(route('documents.history'))->get(route('documents.download', $document->id))
            ->assertRedirect(route('documents.history'))
            ->assertSessionHasErrors('file');

        $this->actingAs($this->user)->get(route('documents.show', $document->id))->assertOk()->assertSee('DOCX file missing');
        $this->assertNotNull($document->fresh());
    }

    public function test_storage_that_cannot_be_checked_is_not_reported_as_missing(): void
    {
        $document = $this->generatedInvoice();
        // A disk name that is not configured makes Storage::disk() throw: the file state cannot be checked.
        $document->forceFill(['file_disk' => 'maxport-unconfigured-disk'])->save();

        $this->actingAs($this->user)->get(route('documents.history'))
            ->assertOk()
            ->assertSee('File cannot be checked')
            ->assertDontSee('File missing</span>', false)
            ->assertDontSee(route('documents.download', $document->id), false);

        $this->actingAs($this->user)->get(route('documents.types', $document->product_export_case_id))
            ->assertOk()
            ->assertSee('File cannot be checked - storage not responding')
            ->assertSee('cannot be checked right now')
            ->assertDontSee('DOCX file missing - generate again')
            ->assertSee('0 of 4 available documents generated');
    }

    public function test_undecryptable_document_stays_in_history_without_broken_buttons(): void
    {
        $document = $this->draft($this->makeCase(), 'commercial_invoice', 'INV-BROKEN-1');
        DB::table('export_documents')->where('id', $document->id)->update(['data' => 'not-encrypted-data']);

        $this->actingAs($this->user)->get(route('documents.history'))
            ->assertOk()
            ->assertSee('INV-BROKEN-1')
            ->assertSee('Document data cannot be read')
            ->assertDontSee(route('documents.show', $document->id), false)
            ->assertDontSee(route('documents.edit', $document->id), false);

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertRedirect(route('documents.history'))->assertSessionHasErrors('document');
    }

    public function test_other_users_cannot_download_or_preview_from_history(): void
    {
        $document = $this->generatedInvoice();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('documents.history'))->assertOk()->assertDontSee('INV-HIST-0001');
        $this->actingAs($intruder)->get(route('documents.show', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.download', $document->id))->assertNotFound();
    }

    // ---- Document Center -------------------------------------------------

    public function test_document_center_counts_only_generated_documents_with_an_available_file(): void
    {
        $case = $this->makeCase();
        $document = $this->generatedInvoice($case);

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('1 of 4 available documents generated')
            ->assertSee('Document types generated (DOCX available)');

        Storage::disk('local')->delete($document->file_path);

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('0 of 4 available documents generated')
            ->assertSee('<div class="stat-value">0 of 4</div>', false)
            ->assertSee('DOCX file missing - generate again')
            ->assertSee('1 generated document with the DOCX file missing');
    }

    public function test_generated_card_counts_document_types_like_the_progress_bar(): void
    {
        $case = $this->makeCase();
        // Several Commercial Invoices with a real DOCX, and no other document type at all.
        $this->generatedInvoice($case, 'INV-MULTI-0001');
        $this->generatedInvoice($case, 'INV-MULTI-0002');
        $this->generatedInvoice($case, 'INV-MULTI-0003');
        $this->assertSame(3, ExportDocument::where('status', 'generated')->count());
        $this->assertSame(0, ExportDocument::where('document_type', '!=', 'commercial_invoice')->count());

        $html = $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('1 of 4 available documents generated')
            ->assertSee('25%')
            ->assertSee('Document types generated (DOCX available)')
            ->getContent();

        // Card and progress bar use the same basis: 1 document TYPE out of 4, not 3 records.
        $this->assertMatchesRegularExpression(
            '/Document types generated \(DOCX available\)<\/div><div class="stat-value">1 of 4<\/div>/',
            $html
        );
        $this->assertStringNotContainsString('<div class="stat-value">3 of 4</div>', $html);
        $this->assertStringNotContainsString('<div class="stat-value">3</div>', $html);
        $this->assertStringContainsString('width: 25%', $html);
    }

    public function test_peb_draft_appears_in_document_center_only_as_generated_when_a_docx_exists(): void
    {
        $case = $this->makeCase();
        $this->draft($case, 'peb_draft', 'PEBD-CENTER-1');

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('PEB Draft')
            ->assertSee('Draft - needs completion')
            ->assertSee('0 of 4 available documents generated');

        $this->actingAs($this->user)->get(route('documents.history', ['type' => 'peb_draft']))
            ->assertOk()->assertSee('PEBD-CENTER-1')->assertSee('No DOCX yet');
    }

    public function test_document_center_does_not_invent_a_destination_country(): void
    {
        // Product Identification does not record a destination country, so none may be shown as fact.
        $case = $this->makeCase();

        $html = $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee('Not specified (enter the destination country in the PEB Draft)')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<div class="k">Destination<\/div>\s*<p>Singapore<\/p>/', $html);
    }

    public function test_document_center_links_to_history_of_the_product(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()->assertSee(route('documents.history', ['product' => $case->id]), false);
        $this->actingAs($this->user)->get(route('documents.index'))
            ->assertOk()->assertSee(route('documents.history'), false);
    }
}
