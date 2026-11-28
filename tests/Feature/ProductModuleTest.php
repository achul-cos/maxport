<?php
namespace Tests\Feature;

use App\Models\ProductCatalogItem;
use App\Models\ProductExportCase;
use App\Models\User;
use App\Services\Products\ExportDocumentPayload;
use App\Services\Products\UsbCBackendIntegration;
use Database\Seeders\ProductCatalogSeeder;
use Database\Seeders\ProductHsCandidateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductCatalogSeeder::class);
        $this->seed(ProductHsCandidateSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    private function newCase(): ProductExportCase
    {
        $product=ProductCatalogItem::where('slug','usb-c-cable')->firstOrFail();
        $this->post(route('products.store'), ['product_id'=>$product->id])->assertRedirect();
        return ProductExportCase::query()->firstOrFail();
    }

    public function test_usb_c_questions_are_loaded_from_actual_backend_json(): void
    {
        $questionKeys=array_column(app(UsbCBackendIntegration::class)->questions(),'key');
        $this->assertCount(8,$questionKeys);
        $this->assertContains('connector_type',$questionKeys);
        $this->assertContains('core_diameter_mm',$questionKeys);
        $this->assertNotContains('quantity_pcs',$questionKeys);
    }

    public function test_four_products_are_available_for_data_collection(): void
    {
        $this->assertEqualsCanonicalizing(
            ['usb-c-cable','lithium-battery','electric-kettle','single-phase-motor'],
            ProductCatalogItem::where('is_active',true)->pluck('slug')->all()
        );
        $this->get(route('products.create'))->assertOk()
            ->assertSee('Baterai Lithium-ion Isi Ulang')
            ->assertSee('Ketel Listrik')
            ->assertSee('Motor AC Satu Fase');
    }

    public function test_electric_kettle_returns_8_digit_candidate_and_prepares_ara_payload(): void
    {
        $product=ProductCatalogItem::where('slug','electric-kettle')->firstOrFail();
        $this->post(route('products.store'), ['product_id'=>$product->id])->assertRedirect();
        $case=ProductExportCase::query()->firstOrFail();
        $this->get(route('products.show',$case->id))->assertOk()->assertSee('Sumber panas');
        $this->post(route('products.technical.save',$case->id),[
            'product_name'=>'Ketel Listrik Contoh',
            'product_description'=>'Ketel listrik untuk memanaskan air minum',
            'technical'=>['heating_source'=>'electric','primary_function'=>'heat_water',
                'capacity_l'=>1.5,'rated_power_w'=>900,'built_in'=>'no','product_form'=>'kettle'],
        ])->assertRedirect(route('products.exporter',$case->id));
        $case->refresh();
        $this->assertSame('electric',$case->technical_answers['heating_source']);
        $this->assertNull($case->classification_result);
        $this->post(route('products.exporter.save',$case->id),[
            'business_name'=>'PT Contoh Elektronik','business_address'=>'Batam, Indonesia',
            'identity_type'=>'NIB','identity_number'=>'1234567890123',
            'contact_email'=>'contoh@example.test','contact_phone'=>'+628123456789',
        ])->assertRedirect(route('products.shipment',$case->id));
        $this->post(route('products.shipment.save',$case->id),[
            'quantity'=>5,'quantity_unit'=>'PCS','net_weight_kg'=>3,'gross_weight_kg'=>4,
            'packaging_type'=>'karton','length_cm'=>30,'width_cm'=>20,'height_cm'=>10,
            'unit_price'=>150,'currency'=>'SGD','buyer_unknown'=>1,
            'incoterm'=>'CFR','incoterm_place'=>'Singapore Port','payment_method'=>'TT',
        ])->assertRedirect(route('products.processing',$case->id));
        $this->post(route('products.classify',$case->id))
            ->assertRedirect(route('products.result',$case->id));
        $case->refresh();
        $this->assertSame('completed',$case->status);
        $this->assertSame('candidate_unverified',$case->classification_result['status']);
        $this->assertSame('85167910',$case->classification_result['hs_code_8_candidate']);
        $this->assertNull($case->classification_result['hs_code_8']);
        $this->assertSame('product_catalog_rule_based',$case->backend_engine);
        $payload=app(ExportDocumentPayload::class)->forUser(auth()->id(),$case->id);
        $this->assertSame('CFR',$payload['shipment_and_transaction']['incoterm']);
        $this->assertNull($payload['product']['hs_code_8']);
        $this->assertSame('85167910',$payload['product']['hs_code_8_candidate']);
    }

    public function test_complete_flow_uses_backend_and_prepares_ara_payload(): void
    {
        $case=$this->newCase();
        $this->get(route('products.show',$case->id))->assertOk()->assertSee('core_diameter_mm');
        $this->post(route('products.technical.save',$case->id),[
          'product_name'=>'USB-C test cable','product_description'=>'Sample USB-C cable for export testing',
          'technical'=>[
            'connector_present'=>'yes','connector_type'=>'USB-C to USB-C',
            'voltage_rating_v'=>'20','telecommunication_use'=>'no',
            'insulation_material'=>'plastic','core_diameter_mm'=>'0.5',
            'flat_cable'=>'no','intended_use'=>'Charging phones',
          ]
        ])->assertRedirect(route('products.exporter',$case->id));
        $this->post(route('products.exporter.save',$case->id),[
          'business_name'=>'PT Contoh','business_address'=>'Batam, Indonesia',
          'identity_type'=>'NIB','identity_number'=>'1234567890123',
          'contact_email'=>'dummy@example.test','contact_phone'=>'+628111111111',
        ])->assertRedirect(route('products.shipment',$case->id));
        $this->post(route('products.shipment.save',$case->id),[
          'quantity'=>100,'quantity_unit'=>'PCS','net_weight_kg'=>2,'gross_weight_kg'=>3,
          'packaging_type'=>'karton','length_cm'=>20,'width_cm'=>20,'height_cm'=>20,
          'unit_price'=>10000,'currency'=>'IDR','buyer_unknown'=>1,
          'incoterm'=>'CFR','incoterm_place'=>'Singapore Port','payment_method'=>'TT',
        ])->assertRedirect(route('products.processing',$case->id));
        $this->post(route('products.classify',$case->id))->assertRedirect(route('products.result',$case->id));
        $case->refresh();
        $this->assertSame('usb_c_php_dataset',$case->backend_engine);
        $this->assertSame('CLS004',$case->classification_result['backend_rule_id']);
        $this->assertSame('85444294',$case->classification_result['hs_code_8_candidate']);
        $this->assertNull($case->classification_result['hs_code_8']);
        $this->assertSame('candidate_unverified',$case->classification_result['status']);
        $this->assertSame('CFR',$case->shipment_information['incoterm']);
        $payload=app(ExportDocumentPayload::class)->forUser(auth()->id(),$case->id);
        $this->assertSame('PT Contoh',$payload['exporter']['business_name']);
        $this->assertNull($payload['product']['hs_code_8']);
        $this->assertSame('85444294',$payload['product']['hs_code_8_candidate']);
    }

    public function test_missing_conditional_answers_are_rejected_by_backend_validator(): void
    {
        $case=$this->newCase();
        $this->post(route('products.technical.save',$case->id),[
          'product_name'=>'USB-C cable','product_description'=>'Cable description',
          'technical'=>['connector_present'=>'yes','insulation_material'=>'plastic','flat_cable'=>'no','intended_use'=>'Charging'],
        ])->assertSessionHasErrors(['connector_type','voltage_rating_v','core_diameter_mm']);
    }

    public function test_case_and_document_payload_are_owner_scoped(): void
    {
        $case=$this->newCase();
        $other=User::factory()->create();
        $this->actingAs($other)->get(route('products.show',$case->id))->assertNotFound();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        app(ExportDocumentPayload::class)->forUser($other->id,$case->id);
    }
}
