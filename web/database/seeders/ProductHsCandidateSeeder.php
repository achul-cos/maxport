<?php

namespace Database\Seeders;

use App\Models\ProductCatalogItem;
use App\Models\ProductHsRule;
use Illuminate\Database\Seeder;

class ProductHsCandidateSeeder extends Seeder
{
    private const SOURCE = 'https://jdih.kemenkeu.go.id/dok/26-pmk-010-2022';

    public function run(): void
    {
        $rules = [];

        $add = function (
            string $product,
            string $code,
            string $description,
            array $conditions
        ) use (&$rules) {
            $rules[$product][] = [$code, $description, $conditions];
        };

        $battery = [
            'rechargeable' => 'yes',
            'chemistry' => ['in' => ['li_ion', 'li_polymer']],
        ];

        foreach ([
            ['85076031', 'laptop', 'Lithium-ion battery pack for laptops'],
            ['85076032', 'aircraft', 'Lithium-ion battery pack for aircraft'],
            ['85076033', 'chapter87_vehicle', 'Lithium-ion battery pack for Chapter 87 vehicles'],
            ['85076039', 'other', 'Other lithium-ion battery packs'],
        ] as [$hs, $use, $label]) {
            $add(
                'lithium-battery',
                $hs,
                $label,
                $battery + [
                    'configuration' => 'pack',
                    'intended_use' => $use,
                ]
            );
        }

        $add(
            'lithium-battery',
            '85076090',
            'Other lithium-ion accumulators',
            $battery + ['configuration' => 'cell']
        );

        $add(
            'electric-kettle',
            '85167910',
            'Electric kettle',
            [
                'heating_source' => 'electric',
                'product_form' => 'kettle',
                'built_in' => 'no',
            ]
        );

        $ac = [
            'power_source' => 'ac',
            'phase' => 'single',
            'motor_design' => 'other_ac',
        ];

        foreach ([
            ['85014011', 'listed_appliance', ['gt' => 37.5, 'max' => 1000]],
            ['85014019', 'other', ['gt' => 37.5, 'max' => 1000]],
            ['85014021', 'listed_appliance', ['gt' => 1000]],
            ['85014029', 'other', ['gt' => 1000]],
        ] as [$hs, $use, $power]) {
            $add(
                'single-phase-motor',
                $hs,
                'Single-phase AC motor, ' . ($use === 'other' ? 'general use' : 'specified appliances'),
                $ac + [
                    'application_group' => $use,
                    'rated_output_w' => $power,
                ]
            );
        }

        $three = [
            'power_source' => 'ac',
            'phase' => 'three',
            'motor_design' => 'other_ac',
        ];

        $appliances = [
            'appliance_8415_8418_8450',
            'appliance_8509_8516',
        ];

        $add(
            'three-phase-motor',
            '85015111',
            'Multiphase AC motor up to 750 W for specified appliances',
            $three + [
                'application_group' => ['in' => $appliances],
                'rated_output_w' => ['gt' => 37.5, 'max' => 750],
            ]
        );

        $add(
            'three-phase-motor',
            '85015119',
            'Other multiphase AC motors up to 750 W',
            $three + [
                'application_group' => ['in' => ['vehicle87', 'other']],
                'rated_output_w' => ['gt' => 37.5, 'max' => 750],
            ]
        );

        foreach ([
            ['85015211', $appliances, 750, 1000],
            ['85015212', ['vehicle87'], 750, 1000],
            ['85015219', ['other'], 750, 1000],
            ['85015221', $appliances, 1000, 37500],
            ['85015222', ['vehicle87'], 1000, 37500],
            ['85015229', ['other'], 1000, 37500],
            ['85015231', ['appliance_8415_8418_8450'], 37500, 75000],
            ['85015232', ['vehicle87'], 37500, 75000],
            ['85015239', ['appliance_8509_8516', 'other'], 37500, 75000],
        ] as [$hs, $uses, $min, $max]) {
            $add(
                'three-phase-motor',
                $hs,
                'Multiphase AC motor, output above ' . $min . ' up to ' . $max . ' W',
                $three + [
                    'application_group' => ['in' => $uses],
                    'rated_output_w' => [
                        'gt' => $min,
                        'max' => $max,
                    ],
                ]
            );
        }

        $add(
            'three-phase-motor',
            '85015310',
            'Multiphase AC motor above 75 kW for Chapter 87 vehicles',
            $three + [
                'application_group' => 'vehicle87',
                'rated_output_w' => ['gt' => 75000],
            ]
        );

        $add(
            'three-phase-motor',
            '85015390',
            'Other multiphase AC motors above 75 kW',
            $three + [
                'application_group' => [
                    'in' => [
                        'appliance_8415_8418_8450',
                        'appliance_8509_8516',
                        'other',
                    ],
                ],
                'rated_output_w' => ['gt' => 75000],
            ]
        );

        $dc = [
            'power_source' => 'dc',
            'device_kind' => 'motor',
        ];

        $add(
            'dc-motor',
            '85013130',
            'DC motor up to 750 W for specified appliances',
            $dc + [
                'application_group' => ['in' => $appliances],
                'rated_output_w' => ['gt' => 37.5, 'max' => 750],
            ]
        );

        $add(
            'dc-motor',
            '85013160',
            'DC motor up to 750 W for Chapter 87 vehicles',
            $dc + [
                'application_group' => 'vehicle87',
                'rated_output_w' => ['gt' => 37.5, 'max' => 750],
            ]
        );

        $add(
            'dc-motor',
            '85013170',
            'Other DC motors up to 750 W',
            $dc + [
                'application_group' => 'other',
                'rated_output_w' => ['gt' => 37.5, 'max' => 750],
            ]
        );

        $add(
            'dc-motor',
            '85013221',
            'DC motor above 750 W and up to 37.5 kW for specified appliances',
            $dc + [
                'application_group' => ['in' => $appliances],
                'rated_output_w' => ['gt' => 750, 'max' => 37500],
            ]
        );

        $add(
            'dc-motor',
            '85013224',
            'DC motor above 750 W and up to 37.5 kW for Chapter 87 vehicles',
            $dc + [
                'application_group' => 'vehicle87',
                'rated_output_w' => ['gt' => 750, 'max' => 37500],
            ]
        );

        $add(
            'dc-motor',
            '85013225',
            'Other DC motors above 750 W and up to 37.5 kW',
            $dc + [
                'application_group' => 'other',
                'rated_output_w' => ['gt' => 750, 'max' => 37500],
            ]
        );

        $add(
            'dc-motor',
            '85013231',
            'DC motor above 37.5 kW and up to 75 kW for specified appliances',
            $dc + [
                'application_group' => 'appliance_8415_8418_8450',
                'rated_output_w' => ['gt' => 37500, 'max' => 75000],
            ]
        );

        $add(
            'dc-motor',
            '85013232',
            'Other DC motors above 37.5 kW and up to 75 kW',
            $dc + [
                'application_group' => [
                    'in' => [
                        'appliance_8509_8516',
                        'vehicle87',
                        'other',
                    ],
                ],
                'rated_output_w' => ['gt' => 37500, 'max' => 75000],
            ]
        );

        $add(
            'dc-motor',
            '85013310',
            'DC motor above 75 kW and up to 375 kW for Chapter 87 vehicles',
            $dc + [
                'application_group' => 'vehicle87',
                'rated_output_w' => ['gt' => 75000, 'max' => 375000],
            ]
        );

        $add(
            'dc-motor',
            '85013390',
            'Other DC motors above 75 kW and up to 375 kW',
            $dc + [
                'application_group' => [
                    'in' => [
                        'appliance_8415_8418_8450',
                        'appliance_8509_8516',
                        'other',
                    ],
                ],
                'rated_output_w' => ['gt' => 75000, 'max' => 375000],
            ]
        );

        $add(
            'dc-motor',
            '85013400',
            'DC motor above 375 kW',
            $dc + [
                'rated_output_w' => ['gt' => 375000],
            ]
        );

        $lan = [
            'telecom_use' => 'yes',
            'underwater' => 'no',
            'insulation_material' => ['in' => ['plastic', 'rubber', 'paper']],
            'rated_voltage_v' => ['max' => 80],
        ];

        $add(
            'lan-cable',
            '85444213',
            'Insulated network cable with connectors',
            $lan + ['connector_present' => 'yes']
        );

        $add(
            'lan-cable',
            '85444913',
            'Insulated network cable without connectors',
            $lan + ['connector_present' => 'no']
        );

        $power = [
            'telecom_use' => 'no',
            'rated_voltage_v' => ['gt' => 80, 'max' => 1000],
        ];

        $add(
            'power-cable',
            '85444941',
            'Plastic-insulated power cable without connectors',
            $power + [
                'connector_present' => 'no',
                'insulation_material' => 'plastic',
            ]
        );

        $add(
            'power-cable',
            '85444942',
            'Rubber- or paper-insulated power cable without connectors',
            $power + [
                'connector_present' => 'no',
                'insulation_material' => ['in' => ['rubber', 'paper']],
            ]
        );

        foreach ([
            ['85444294', ['max' => 5]],
            ['85444295', ['gt' => 5, 'max' => 19.5]],
            ['85444296', ['gt' => 19.5]],
        ] as [$code, $diameter]) {
            $add(
                'power-cable',
                $code,
                'Plastic-insulated power cable with connectors',
                $power + [
                    'connector_present' => 'yes',
                    'insulation_material' => 'plastic',
                    'core_diameter_mm' => $diameter,
                ]
            );
        }

        $add(
            'power-cable',
            '85444297',
            'Rubber- or paper-insulated power cable with connectors',
            $power + [
                'connector_present' => 'yes',
                'insulation_material' => ['in' => ['rubber', 'paper']],
            ]
        );

        $alkaline = [
            'rechargeable' => 'no',
            'chemistry' => 'alkaline_mn',
        ];

        $add(
            'alkaline-battery',
            '85061012',
            'Primary alkaline manganese dioxide battery with external volume up to 300 cm³',
            $alkaline + [
                'external_volume_cm3' => ['max' => 300],
            ]
        );

        $add(
            'alkaline-battery',
            '85061099',
            'Other primary manganese dioxide batteries with external volume above 300 cm³',
            $alkaline + [
                'external_volume_cm3' => ['gt' => 300],
            ]
        );

        $lead = [
            'chemistry' => 'lead_acid',
            'aircraft_use' => 'yes',
        ];

        $add(
            'lead-acid-battery',
            '85071010',
            'Lead-acid accumulator for aircraft piston-engine starting',
            $lead + [
                'piston_starter' => 'yes',
            ]
        );

        $add(
            'lead-acid-battery',
            '85072010',
            'Other lead-acid accumulators for aircraft',
            $lead + [
                'piston_starter' => 'no',
            ]
        );

        foreach ([
            ['yes', '85071092', '85071095', '85071096'],
            ['no', '85072094', '85072095', '85072096'],
        ] as [$starter, $low, $mid, $high]) {
            $baseLead = [
                'chemistry' => 'lead_acid',
                'aircraft_use' => 'no',
                'piston_starter' => $starter,
                'nominal_voltage_v' => ['in' => ['6', '12']],
                'discharge_capacity_ah' => ['max' => 200],
            ];

            $add(
                'lead-acid-battery',
                $low,
                'Lead-acid accumulator with case height up to 13 cm',
                $baseLead + [
                    'body_height_cm' => ['max' => 13],
                ]
            );

            $add(
                'lead-acid-battery',
                $mid,
                'Lead-acid accumulator with case height above 13 cm and up to 23 cm',
                $baseLead + [
                    'body_height_cm' => ['gt' => 13, 'max' => 23],
                ]
            );

            $add(
                'lead-acid-battery',
                $high,
                'Lead-acid accumulator with case height above 23 cm',
                $baseLead + [
                    'body_height_cm' => ['gt' => 23],
                ]
            );
        }

        $add(
            'blender',
            '85094000',
            'Electric food grinder or mixer for household use',
            [
                'product_type' => 'food_mixer',
                'self_contained_motor' => 'yes',
                'domestic_use' => 'yes',
            ]
        );

        $add(
            'electric-iron',
            '85164010',
            'Electric iron designed to use steam from an industrial boiler',
            [
                'product_type' => 'smoothing_iron',
                'industrial_boiler_steam' => 'yes',
            ]
        );

        $add(
            'electric-iron',
            '85164090',
            'Other electric irons',
            [
                'product_type' => 'smoothing_iron',
                'industrial_boiler_steam' => 'no',
            ]
        );

        foreach ($rules as $slug => $entries) {
            $product = ProductCatalogItem::where('slug', $slug)->firstOrFail();

            $codes = array_column($entries, 0);

            ProductHsRule::where('product_id', $product->id)
                ->whereNotIn('hs_code', $codes)
                ->whereNull('reviewed_at')
                ->update(['is_active' => false]);

            foreach ($entries as [$hs, $description, $conditions]) {
                ProductHsRule::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'hs_code' => $hs,
                    ],
                    [
                        'description' => $description,
                        'conditions' => $conditions,
                        'source_title' => 'BTKI 2022 — Chapter 85',
                        'source_url' => self::SOURCE,
                        'reference_edition' => 'BTKI 2022',
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
