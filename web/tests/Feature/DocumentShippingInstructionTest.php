<?php

namespace Tests\Feature;

use App\Models\ExportDocument;
use App\Models\User;
use App\Services\Documents\DocumentDefinitions;

class DocumentShippingInstructionTest extends DocumentTestCase
{
    private function input(array $overrides = []): array
    {
        return array_merge([
            'si_number' => 'SI-TEST-0001', 'si_date' => '2026-12-01', 'booking_number' => '', 'shipping_date' => '',
            'shipper_name' => 'CV Batam Sejahtera', 'shipper_address' => 'Jl. Industri 12, Batam', 'shipper_contact' => 'export@batam.example',
            'consignee_name' => 'Marina Trading Pte Ltd', 'consignee_address' => '21 Raffles Place, Singapore',
            'notify_name' => '', 'notify_address' => '',
            'port_of_loading' => 'Batu Ampar, Batam', 'port_of_destination' => 'Singapore',
            'place_of_receipt' => '', 'place_of_delivery' => '', 'vessel_name' => '', 'voyage_number' => '',
            'goods_description' => 'Electric Kettle - Portable electric kettle', 'hs_code' => '85167910',
            'number_of_packages' => 10, 'package_type' => 'karton', 'gross_weight_kg' => 280, 'measurement_cbm' => '',
            'container_information' => '', 'freight_terms' => 'PREPAID', 'shipping_instructions' => '',
        ], $overrides);
    }

    private function createDoc(array $input = []): ExportDocument
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'shipping_instruction']), $this->input($input))
            ->assertSessionHasNoErrors();

        return ExportDocument::where('document_type', 'shipping_instruction')->firstOrFail();
    }

    public function test_form_is_prefilled_from_exporter_buyer_and_product_data(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'shipping_instruction']))
            ->assertOk()
            ->assertSee('CV Batam Sejahtera')
            ->assertSee('export@batam.example / +62 812 0000 0000')
            ->assertSee('Marina Trading Pte Ltd')
            ->assertSee('Electric Kettle - Portable electric kettle for heating water.')
            ->assertSee('value="280"', false)
            ->assertSee('has not been verified');
    }

    public function test_unknown_buyer_leaves_the_consignee_empty(): void
    {
        $case = $this->makeCase(null, ['shipment_information' => [
            'quantity' => 5, 'quantity_unit' => 'PCS', 'unit_price' => 1, 'currency' => 'USD',
            'gross_weight_kg' => 10, 'packaging_type' => 'karton',
            'buyer_unknown' => true, 'buyer_name' => null, 'buyer_address' => null,
            'incoterm' => 'FOB', 'incoterm_place' => 'Batam', 'payment_method' => 'TT',
        ]]);

        $this->actingAs($this->user)->get(route('documents.create', [$case->id, 'shipping_instruction']))
            ->assertOk()->assertDontSee('Marina Trading')->assertSee('name="consignee_name"', false);
    }

    public function test_ports_cargo_and_parties_are_required_to_generate(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'shipping_instruction']), $this->input([
                'port_of_loading' => '', 'port_of_destination' => '', 'number_of_packages' => '', 'consignee_name' => '',
            ]))
            ->assertSessionHasErrors(['port_of_loading', 'port_of_destination', 'number_of_packages', 'consignee_name']);
        $this->assertSame(0, ExportDocument::count());
    }

    public function test_vessel_booking_and_voyage_are_optional(): void
    {
        $document = $this->createDoc();

        $this->assertSame('generated', $document->status);
        $xml = $this->docxXml($document);
        $this->assertStringContainsString('Vessel / Voyage: - / -', $xml);
    }

    public function test_notify_party_address_is_needed_when_a_name_is_given(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'shipping_instruction']), $this->input(['notify_name' => 'Some Notify Co']))
            ->assertSessionHasErrors('notify_address');
        $this->assertContains('Notify Party Address', DocumentDefinitions::completion('shipping_instruction', $this->input(['notify_name' => 'X']))['missing']);
    }

    public function test_draft_can_be_saved_with_almost_nothing(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->user)
            ->post(route('documents.store', [$case->id, 'shipping_instruction']), ['action' => 'draft', 'shipper_name' => 'CV Batam Sejahtera'])
            ->assertSessionHasNoErrors();

        $document = ExportDocument::firstOrFail();
        $this->assertSame('draft', $document->status);
        $this->assertNull($document->file_path);
    }

    public function test_docx_contains_the_shipping_data_and_the_hs_warning(): void
    {
        $document = $this->createDoc([
            'booking_number' => 'BK-778', 'vessel_name' => 'MV Example', 'voyage_number' => 'V12',
            'measurement_cbm' => '0,72', 'notify_name' => 'Notify Co', 'notify_address' => 'Somewhere 1',
            'shipping_instructions' => "Keep dry\nHandle with care",
        ]);

        $xml = $this->docxXml($document);
        $this->assertStringContainsString('SHIPPING INSTRUCTION', $xml);
        $this->assertStringContainsString('CV Batam Sejahtera', $xml);
        $this->assertStringContainsString('Batu Ampar, Batam', $xml);
        $this->assertStringContainsString('BK-778', $xml);
        $this->assertStringContainsString('MV Example / V12', $xml);
        $this->assertStringContainsString('10 Carton', $xml);
        $this->assertStringContainsString('280 kg', $xml);
        $this->assertStringContainsString('0.72 m3', $xml);
        $this->assertStringContainsString('Freight Prepaid', $xml);
        $this->assertStringContainsString('Notify Co', $xml);
        $this->assertStringContainsString('Keep dry', $xml);
        $this->assertStringContainsString('85167910 *', $xml);
        $this->assertStringContainsString('has NOT been verified', $xml);
        $this->assertStringNotContainsString('${', $xml);
    }

    public function test_notify_party_defaults_to_same_as_consignee(): void
    {
        $this->assertStringContainsString('Same as consignee', $this->docxXml($this->createDoc()));
    }

    public function test_preview_paper_marks_missing_data_and_escapes_html(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->user)->post(route('documents.store', [$case->id, 'shipping_instruction']), [
            'action' => 'preview', 'shipper_name' => '<b>Bold Shipper</b>',
        ]);
        $document = ExportDocument::firstOrFail();

        $this->actingAs($this->user)->get(route('documents.show', $document->id))
            ->assertOk()
            ->assertSee('SHIPPING INSTRUCTION')
            ->assertSee('Consignee information to be completed')
            ->assertDontSee('<b>Bold Shipper</b>', false)
            ->assertSee('&lt;b&gt;Bold Shipper&lt;/b&gt;', false);
    }

    public function test_ownership_is_enforced(): void
    {
        $document = $this->createDoc();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('documents.show', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.edit', $document->id))->assertNotFound();
        $this->actingAs($intruder)->post(route('documents.generate', $document->id))->assertNotFound();
        $this->actingAs($intruder)->get(route('documents.download', $document->id))->assertNotFound();
    }

    public function test_download_works_for_generated_and_not_for_changed_drafts(): void
    {
        $document = $this->createDoc();

        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertOk();

        $this->actingAs($this->user)
            ->put(route('documents.update', $document->id), $this->input(['action' => 'draft', 'booking_number' => 'BK-1']));

        $this->actingAs($this->user)->get(route('documents.download', $document->id))->assertNotFound();
    }
}
