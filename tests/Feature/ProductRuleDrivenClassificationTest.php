<?php

namespace Tests\Feature;

use App\Models\ProductCatalogItem;
use App\Models\ProductExportCase;
use App\Services\Products\ProductClassificationEngine;
use App\Services\Products\ProductRuleConditionMatcher;
use Database\Seeders\ProductCatalogSeeder;
use Database\Seeders\ProductHsCandidateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductRuleDrivenClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductCatalogSeeder::class);
        $this->seed(ProductHsCandidateSeeder::class);
    }

    private function classify(
        string $slug,
        array $answers
    ): array {
        $product = ProductCatalogItem::where(
            'slug',
            $slug
        )->firstOrFail();

        $case = new ProductExportCase([
            'product_id' => $product->id,
            'technical_answers' => $answers,
        ]);

        $case->setRelation('product', $product);

        return app(ProductClassificationEngine::class)
            ->classify($case);
    }

    public function test_kettle_capacity_and_wattage_can_vary_without_changing_the_candidate(): void
    {
        foreach ([
            [0.5, 600],
            [1.3, 1300],
            [2.2, 1800],
            [3.5, 2400],
            [5.0, 3000],
        ] as [$capacity, $watts]) {
            $result = $this->classify(
                'electric-kettle',
                [
                    'heating_source' => 'electric',
                    'primary_function' => 'heat_water',
                    'built_in' => 'no',
                    'product_form' => 'kettle',
                    'capacity_l' => $capacity,
                    'rated_power_w' => $watts,
                ]
            );

            $this->assertSame(
                '85167910',
                $result['hs_code_8_candidate']
            );

            $this->assertSame(
                'database_hs_rules',
                $result['engine']
            );

            $this->assertContains(
                'rated_power_w',
                $result['non_decisive_attributes']
            );
        }
    }

    public function test_motor_threshold_is_determined_by_database_rules(): void
    {
        foreach ([
            38,
            500,
            999,
            1000,
            1000.1,
            1540,
            3000,
        ] as $watts) {
            $result = $this->classify(
                'single-phase-motor',
                [
                    'power_source' => 'ac',
                    'phase' => 'single',
                    'motor_design' => 'other_ac',
                    'application_group' => 'other',
                    'rated_output_w' => $watts,
                ]
            );

            $expected = $watts <= 1000
                ? '85014019'
                : '85014029';

            $this->assertSame(
                $expected,
                $result['hs_code_8_candidate']
            );
        }
    }

    public function test_battery_capacity_does_not_change_the_candidate_when_other_attributes_match(): void
    {
        foreach ([
            35.5,
            50,
            75,
            95.8,
        ] as $capacity) {
            $result = $this->classify(
                'lithium-battery',
                [
                    'rechargeable' => 'yes',
                    'chemistry' => 'li_ion',
                    'configuration' => 'pack',
                    'intended_use' => 'laptop',
                    'capacity_wh' => $capacity,
                ]
            );

            $this->assertSame(
                '85076031',
                $result['hs_code_8_candidate']
            );
        }
    }

    public function test_missing_required_classification_information_does_not_produce_a_guess(): void
    {
        $result = $this->classify(
            'lithium-battery',
            [
                'rechargeable' => 'yes',
                'chemistry' => 'li_ion',
                'configuration' => 'pack',
            ]
        );

        $this->assertSame(
            'needs_information',
            $result['status']
        );

        $this->assertContains(
            'intended_use',
            $result['missing_attributes']
        );

        $this->assertNull(
            $result['hs_code_8_candidate']
        );
    }

    public function test_unsupported_product_variant_does_not_receive_an_incorrect_kettle_code(): void
    {
        $result = $this->classify(
            'electric-kettle',
            [
                'heating_source' => 'electric',
                'primary_function' => 'heat_water',
                'built_in' => 'yes',
                'product_form' => 'other',
            ]
        );

        $this->assertSame(
            'unsupported_variant',
            $result['status']
        );

        $this->assertNull(
            $result['hs_code_8_candidate']
        );
    }

    public function test_matcher_accepts_english_product_descriptions(): void
    {
        $matcher = app(
            ProductRuleConditionMatcher::class
        );

        $answers = $matcher->normalize([
            'heating_source' => 'Electricity',
            'primary_function' => 'Boil water',
            'product_form' => 'Electric kettle',
            'built_in' => 'Not built in',
        ]);

        $inspection = $matcher->inspect(
            [
                'heating_source' => 'electric',
                'primary_function' => 'heat_water',
                'product_form' => 'kettle',
                'built_in' => 'no',
            ],
            $answers
        );

        $this->assertSame(
            [],
            $inspection['mismatched']
        );

        $this->assertSame(
            [],
            $inspection['missing']
        );
    }

    public function test_matcher_remains_compatible_with_legacy_indonesian_answers(): void
    {
        $matcher = app(
            ProductRuleConditionMatcher::class
        );

        $answers = $matcher->normalize([
            'heating_source' => 'Listrik',
            'primary_function' => 'Mendidihkan air',
            'product_form' => 'Teko Listrik',
            'built_in' => 'Tidak',
        ]);

        $inspection = $matcher->inspect(
            [
                'heating_source' => 'electric',
                'primary_function' => 'heat_water',
                'product_form' => 'kettle',
                'built_in' => 'no',
            ],
            $answers
        );

        $this->assertSame(
            [],
            $inspection['mismatched']
        );

        $this->assertSame(
            [],
            $inspection['missing']
        );
    }
}
