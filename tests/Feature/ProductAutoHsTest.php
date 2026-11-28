<?php
namespace Tests\Feature;

use App\Models\ProductCatalogItem;
use App\Models\ProductExportCase;
use App\Models\User;
use App\Services\Products\ProductClassificationEngine;
use Database\Seeders\ProductCatalogSeeder;
use Database\Seeders\ProductHsCandidateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAutoHsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductCatalogSeeder::class);
        $this->seed(ProductHsCandidateSeeder::class);
    }

    private function classify(string $slug, array $attributes): array
    {
        $product = ProductCatalogItem::where('slug', $slug)->firstOrFail();
        $case = new ProductExportCase([
            'product_id' => $product->id,
            'technical_answers' => $attributes,
        ]);
        $case->setRelation('product', $product);
        return app(ProductClassificationEngine::class)->classify($case);
    }

    public function test_battery_pack_for_laptop_gets_85076031(): void
    {
        $result = $this->classify('lithium-battery', [
            'rechargeable'=>'yes', 'chemistry'=>'li_ion',
            'configuration'=>'pack', 'intended_use'=>'laptop',
        ]);
        $this->assertSame('85076031', $result['hs_code_8_candidate']);
        $this->assertSame('candidate_unverified', $result['status']);
        $this->assertNull($result['hs_code_8']);
    }

    public function test_battery_cell_gets_85076090(): void
    {
        $result = $this->classify('lithium-battery', [
            'rechargeable'=>'yes', 'chemistry'=>'li_ion',
            'configuration'=>'cell',
        ]);
        $this->assertSame('85076090', $result['hs_code_8_candidate']);
    }

    public function test_regular_electric_kettle_gets_85167910(): void
    {
        $result = $this->classify('electric-kettle', [
            'heating_source'=>'electric', 'primary_function'=>'heat_water',
            'built_in'=>'no', 'product_form'=>'kettle',
        ]);
        $this->assertSame('85167910', $result['hs_code_8_candidate']);
    }

    public function test_regular_single_phase_ac_motor_750w_gets_85014019(): void
    {
        $result = $this->classify('single-phase-motor', [
            'power_source'=>'ac', 'phase'=>'single', 'motor_design'=>'other_ac',
            'application_group'=>'other', 'rated_output_w'=>750,
        ]);
        $this->assertSame('85014019', $result['hs_code_8_candidate']);
    }

    public function test_single_phase_motor_above_1kw_gets_85014029(): void
    {
        $result = $this->classify('single-phase-motor', [
            'power_source'=>'ac', 'phase'=>'single', 'motor_design'=>'other_ac',
            'application_group'=>'other', 'rated_output_w'=>1200,
        ]);
        $this->assertSame('85014029', $result['hs_code_8_candidate']);
    }

    public function test_unsupported_motor_is_not_given_a_fake_code(): void
    {
        $result = $this->classify('single-phase-motor', [
            'power_source'=>'dc', 'phase'=>'single', 'motor_design'=>'universal_acdc',
            'application_group'=>'other', 'rated_output_w'=>30,
        ]);
        $this->assertSame('unsupported_variant', $result['status']);
        $this->assertNull($result['hs_code_8_candidate']);
    }
}
