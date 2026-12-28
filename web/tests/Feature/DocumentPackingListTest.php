<?php

namespace Tests\Feature;

use App\Models\ExportDocument;
use App\Models\User;
use App\Services\Documents\DocumentDefinitions;

class DocumentPackingListTest extends DocumentTestCase
{
    private function input(array $overrides = []): array
    {
        return array_merge([
            'packing_list_number' => 'PL-TEST-0001', 'packing_list_date' => '2026-12-01', 'reference_invoice_number' => 'INV-REF-1',
            'exporter_name' => 'CV Batam Sejahtera', 'exporter_address' => 'Jl. Industri 12, Batam',
            'exporter_email' => 'export@batam.example', 'exporter_phone' => '',
            'buyer_name' => 'Marina Trading Pte Ltd', 'buyer_address' => '21 Raffles Place, Singapore',
            'consignee_name' => '', 'consignee_address' => '',
            'product_name' => 'Electric Kettle', 'product_description' => 'Portable electric kettle',
            'hs_code' => '85167910', 'quantity' => 100, 'unit' => 'PCS',
            'number_of_packages' => 10, 'package_type' => 'karton',
            'net_weight_kg' => 250, 'gross_weight_kg' => 280,
            'length_cm' => 60, 'width_cm' => 40, 'height_cm' => 30, 'marks_and_numbers' => '',
        ], $overrides);
    }

    private function createDoc(?\App\Models\ProductExportCase $case = null, array $input = []): ExportDocument
    {
        $case ??= $this->makeCase();
        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'packing_list']), $this->input($input))
            ->assertSessionHasNoErrors();

        return ExportDocument::where('document_type', 'packing_list')->firstOrFail();
    }

    public function test_document_center_offers_packing_list_and_peb_draft(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.types', $case->id))
            ->assertOk()
            ->assertSee(route('documents.create', [$case->id, 'packing_list']), false)
            ->assertSee(route('documents.create', [$case->id, 'peb_draft']), false);
    }

    public function test_form_is_prefilled_with_weights_packaging_and_marks_them_auto_filled(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'packing_list']))
            ->assertOk()
            ->assertSee('CV Batam Sejahtera')
            ->assertSee('Marina Trading Pte Ltd')
            ->assertSee('value="250"', false)
            ->assertSee('value="280"', false)
            ->assertSee('Auto-filled')
            ->assertSee('has not been verified');
    }

    public function test_reference_invoice_number_comes_from_the_invoice_of_the_same_product(): void
    {
        $case = $this->makeCase();
        ExportDocument::create([
            'user_id' => $this->user->id, 'product_export_case_id' => $case->id, 'document_type' => 'commercial_invoice',
            'document_number' => 'INV-ALREADY-42', 'status' => 'generated', 'data' => ['x' => 1], 'source_snapshot' => ['y' => 2],
        ]);

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'packing_list']))
            ->assertOk()->assertSee('INV-ALREADY-42');
    }

    public function test_reference_invoice_stays_empty_when_no_invoice_exists(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'packing_list']))
            ->assertOk()->assertDontSee('INV-');
    }

    public function test_required_packaging_fields_are_enforced_on_generate(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'packing_list']), $this->input(['number_of_packages' => '', 'package_type' => '', 'net_weight_kg' => '']))
            ->assertSessionHasErrors(['number_of_packages', 'package_type', 'net_weight_kg']);
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_gross_weight_cannot_be_less_than_net_weight(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'packing_list']), $this->input(['net_weight_kg' => 300, 'gross_weight_kg' => 280]))
            ->assertSessionHasErrors('gross_weight_kg');
    }

    public function test_draft_accepts_missing_data_and_the_weight_comparison_is_not_applied(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'packing_list']), ['action' => 'draft', 'gross_weight_kg' => 5])
            ->assertSessionHasNoErrors();

        $this->assertSame('draft', ExportDocument::firstOrFail()->status);
    }

    public function test_ambiguous_numbers_are_rejected_instead_of_guessed(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'packing_list']), $this->input(['quantity' => '1.000']))
            ->assertSessionHasErrors('quantity');
    }

    public function test_comma_decimals_are_accepted(): void
    {
        $document = $this->createDoc(null, ['net_weight_kg' => '250,5', 'gross_weight_kg' => '280,25']);

        $this->assertSame('250.5', $document->data['net_weight_kg']);
        $this->assertSame('280.25', $document->data['gross_weight_kg']);
    }

    public function test_generation_stores_the_file_and_the_docx_contains_the_data(): void
    {
        $document = $this->createDoc();

        $this->assertSame('generated', $document->status);
        $this->assertSame('PL-TEST-0001', $document->document_number);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($document->file_path);

        $xml = $this->docxXml($document);
        $this->assertStringContainsString('PACKING LIST', $xml);
        $this->assertStringContainsString('CV Batam Sejahtera', $xml);
        $this->assertStringContainsString('Marina Trading Pte Ltd', $xml);
        $this->assertStringContainsString('INV-REF-1', $xml);
        $this->assertStringContainsString('Same as buyer', $xml);
        $this->assertStringContainsString('10 Carton', $xml);      // total packages
        $this->assertStringContainsString('0.720 m3', $xml);       // 0.6 x 0.4 x 0.3 x 10 packages
        $this->assertStringContainsString('60 x 40 x 30 cm', $xml);
        $this->assertStringContainsString('85167910 *', $xml);
        $this->assertStringContainsString('has NOT been verified', $xml);
        $this->assertStringNotContainsString('${', $xml);
    }

    public function test_volume_is_dash_when_dimensions_are_missing(): void
    {
        $document = $this->createDoc(null, ['length_cm' => '', 'width_cm' => '', 'height_cm' => '']);

        $xml = $this->docxXml($document);
        $this->assertStringContainsString('Total volume: -', $xml);
    }

    public function test_consignee_pair_is_required_together(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'packing_list']), $this->input(['consignee_name' => 'Someone']))
            ->assertSessionHasErrors('consignee_address');

        $this->assertContains('Consignee Address', DocumentDefinitions::completion('packing_list', $this->input(['consignee_name' => 'Someone']))['missing']);
        $this->assertTrue(DocumentDefinitions::completion('packing_list', $this->input())['complete']);
    }

    public function test_preview_shows_the_packing_list_paper_and_escapes_html(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'packing_list']), $this->input([
            'action' => 'preview', 'buyer_name' => '', 'marks_and_numbers' => '<script>alert(1)</script>',
        ]));
        $document = ExportDocument::firstOrFail();

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertOk()
            ->assertSee('PACKING LIST')
            ->assertSee('Buyer information to be completed')
            ->assertSee('has NOT been verified')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_other_users_cannot_use_the_product_or_the_document(): void
    {
        $document = $this->createDoc();
        $intruder = User::factory()->create();
        $foreignCase = $this->makeCase($intruder);

        $this->actingAs($this->user)->get(route('documents.create', [$foreignCase->id, 'packing_list']))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.show', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.download', $document->id))->assertNotFound();
        $this->actingAs($intruder)->put(route('documents.update', $document->id), $this->input())->assertNotFound();
    }

    public function test_editing_regenerates_the_file_and_leaves_identification_data_untouched(): void
    {
        $case = $this->makeCase();
        $before = $case->fresh()->only(['exporter_information', 'shipment_information', 'classification_result']);
        $document = $this->createDoc($case);

        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->input(['number_of_packages' => 20]))
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(2, $document->revision);
        $this->assertSame('generated', $document->status);
        $this->assertStringContainsString('20 Carton', $this->docxXml($document));
        $this->assertSame($before, $case->fresh()->only(['exporter_information', 'shipment_information', 'classification_result']));
    }

    public function test_invoice_and_packing_list_of_the_same_product_do_not_interfere(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'commercial_invoice']), [
            'action' => 'draft', 'invoice_number' => 'INV-X-1', 'product_name' => 'Electric Kettle',
        ]);
        $this->createDoc($case);

        $this->assertSame(2, ExportDocument::count());
        $this->assertSame(1, ExportDocument::where('document_type', 'commercial_invoice')->count());
        $this->assertSame(1, ExportDocument::where('document_type', 'packing_list')->count());
    }
}
