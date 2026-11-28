<?php

namespace Database\Seeders;

use App\Models\ProductCatalogItem;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['kabel-kawat', 'Cables & Wires', 'Electrical cables and conductors', 'cable'],
            ['baterai', 'Batteries', 'Primary cells and electrical accumulators', 'battery'],
            ['peralatan-rumah-tangga', 'Household Appliances', 'Electrical household appliances', 'house'],
            ['motor-generator', 'Motors & Generators', 'AC and DC electric motors', 'settings'],
        ];

        foreach ($categories as $i => [$slug, $name, $description, $icon]) {
            ProductCategory::updateOrCreate(
                ['slug' => $slug],
                compact('name', 'description', 'icon') + ['sort_order' => $i + 1]
            );
        }

        $categoryId = fn (string $slug) => ProductCategory::where('slug', $slug)->value('id');

        $items = [
            [
                'usb-c-cable',
                'USB-C Cable',
                'Cable equipped with USB-C connectors.',
                'kabel-kawat',
                '8544',
                [],
            ],
            [
                'lan-cable',
                'LAN Cable',
                'Ethernet network cable, with or without connectors.',
                'kabel-kawat',
                '8544',
                [
                    $this->select('connector_present', 'Does the cable have connectors?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->select('telecom_use', 'Is this cable used for network data transmission?', [
                        'yes' => 'Yes',
                    ]),
                    $this->select('underwater', 'Is this a special-purpose submarine cable?', [
                        'no' => 'No',
                        'yes' => 'Yes',
                    ]),
                    $this->select('insulation_material', 'Insulation material', [
                        'plastic' => 'Plastic',
                        'rubber' => 'Rubber',
                        'paper' => 'Paper',
                        'other' => 'Other',
                    ]),
                    $this->number('rated_voltage_v', 'Rated voltage', 'V'),
                ],
            ],
            [
                'power-cable',
                'Power Cable',
                'Insulated low-voltage power cable.',
                'kabel-kawat',
                '8544',
                [
                    $this->select('connector_present', 'Does the cable have connectors?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->select('telecom_use', 'Is this cable used for telecommunications?', [
                        'no' => 'No',
                        'yes' => 'Yes',
                    ]),
                    $this->select('insulation_material', 'Insulation material', [
                        'plastic' => 'Plastic',
                        'rubber' => 'Rubber',
                        'paper' => 'Paper',
                        'other' => 'Other',
                    ]),
                    $this->number('rated_voltage_v', 'Rated voltage', 'V'),
                    $this->number('core_diameter_mm', 'Diameter of each conductor core', 'mm', false),
                ],
            ],
            [
                'lithium-battery',
                'Rechargeable Lithium-ion Battery',
                'Rechargeable lithium-ion accumulator.',
                'baterai',
                '8507',
                [
                    $this->select('rechargeable', 'Is the battery rechargeable?', [
                        'yes' => 'Yes',
                    ]),
                    $this->select('chemistry', 'Battery chemistry', [
                        'li_ion' => 'Lithium-ion',
                        'li_polymer' => 'Lithium polymer',
                        'other' => 'Other',
                    ]),
                    $this->select('configuration', 'Product form', [
                        'cell' => 'Individual cell or accumulator (not a battery pack)',
                        'pack' => 'Battery pack',
                    ]),
                    $this->select('intended_use', 'Battery pack application', [
                        'laptop' => 'Laptop',
                        'aircraft' => 'Aircraft',
                        'chapter87_vehicle' => 'Chapter 87 vehicle',
                        'other' => 'Other',
                    ], 'configuration', 'pack'),
                    $this->number('rated_voltage_v', 'Nominal voltage', 'V', false),
                    $this->number('capacity_wh', 'Energy capacity', 'Wh', false),
                ],
            ],
            [
                'alkaline-battery',
                'Primary Alkaline Battery',
                'Non-rechargeable alkaline manganese dioxide battery.',
                'baterai',
                '8506',
                [
                    $this->select('rechargeable', 'Is the battery rechargeable?', [
                        'no' => 'No',
                    ]),
                    $this->select('chemistry', 'Battery chemistry', [
                        'alkaline_mn' => 'Alkaline manganese dioxide',
                    ]),
                    $this->number('external_volume_cm3', 'External battery volume', 'cm³'),
                ],
            ],
            [
                'lead-acid-battery',
                'Lead-acid Battery',
                'Lead-acid accumulator.',
                'baterai',
                '8507',
                [
                    $this->select('chemistry', 'Battery chemistry', [
                        'lead_acid' => 'Lead-acid',
                    ]),
                    $this->select('aircraft_use', 'Is this battery of a kind used in aircraft?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->select('piston_starter', 'Is this battery used to start a piston engine?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->select('nominal_voltage_v', 'Nominal voltage', [
                        '6' => '6 V',
                        '12' => '12 V',
                        'other' => 'Other than 6 V or 12 V',
                    ]),
                    $this->number('discharge_capacity_ah', 'Discharge capacity', 'Ah'),
                    $this->number('body_height_cm', 'Case height excluding terminals and handles', 'cm'),
                ],
            ],
            [
                'electric-kettle',
                'Electric Kettle',
                'Portable electric kettle for heating water.',
                'peralatan-rumah-tangga',
                '8516',
                [
                    $this->select('heating_source', 'Heating source', [
                        'electric' => 'Electricity',
                        'other' => 'Other',
                    ]),
                    $this->select('product_form', 'Product form', [
                        'kettle' => 'Portable kettle',
                        'other' => 'Not a portable kettle',
                    ]),
                    $this->select('built_in', 'Is the appliance built-in?', [
                        'no' => 'No',
                        'yes' => 'Yes',
                    ]),
                    $this->select('primary_function', 'Additional function', [
                        'heat_water' => 'Heating water',
                        'other' => 'Other',
                    ], null, null, false),
                    $this->number('capacity_l', 'Container capacity', 'liter', false),
                    $this->number('rated_power_w', 'Electrical power', 'W', false),
                ],
            ],
            [
                'blender',
                'Electric Blender',
                'Household food blender with an integrated electric motor.',
                'peralatan-rumah-tangga',
                '8509',
                [
                    $this->select('product_type', 'Device type', [
                        'food_mixer' => 'Food grinder or mixer',
                        'other' => 'Other',
                    ]),
                    $this->select('self_contained_motor', 'Does the appliance have an integrated electric motor?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->select('domestic_use', 'Is it intended for household use?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->number('rated_power_w', 'Motor power', 'W', false),
                ],
            ],
            [
                'electric-iron',
                'Electric Iron',
                'Electric clothes iron.',
                'peralatan-rumah-tangga',
                '8516',
                [
                    $this->select('product_type', 'Device type', [
                        'smoothing_iron' => 'Electric iron',
                        'other' => 'Other',
                    ]),
                    $this->select('industrial_boiler_steam', 'Designed to use steam from an industrial boiler?', [
                        'yes' => 'Yes',
                        'no' => 'No',
                    ]),
                    $this->number('rated_power_w', 'Electrical power', 'W', false),
                ],
            ],
            [
                'single-phase-motor',
                'Single-phase AC Motor',
                'Single-phase alternating-current electric motor.',
                'motor-generator',
                '8501',
                $this->motorQuestions('single'),
            ],
            [
                'three-phase-motor',
                'Three-phase AC Motor',
                'Three-phase alternating-current electric motor.',
                'motor-generator',
                '8501',
                $this->motorQuestions('three'),
            ],
            [
                'dc-motor',
                'DC Motor',
                'Direct-current electric motor, not a generator.',
                'motor-generator',
                '8501',
                $this->motorQuestions('dc'),
            ],
        ];

        foreach ($items as $i => [$slug, $name, $description, $category, $heading, $questions]) {
            ProductCatalogItem::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categoryId($category),
                    'name' => $name,
                    'description' => $description,
                    'heading_hint' => $heading,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                    'questions' => $questions,
                ]
            );
        }

        ProductCatalogItem::whereNotIn('slug', array_column($items, 0))
            ->update(['is_active' => false]);
    }

    private function motorQuestions(string $kind): array
    {
        $questions = [
            $this->select(
                'power_source',
                'Current type',
                $kind === 'dc' ? ['dc' => 'DC'] : ['ac' => 'AC']
            ),
        ];

        if ($kind === 'dc') {
            $questions[] = $this->select(
                'device_kind',
                'Device type',
                ['motor' => 'Motor, not a generator']
            );
        } else {
            $questions[] = $this->select(
                'phase',
                'Number of phases',
                $kind === 'single'
                    ? ['single' => 'Single phase']
                    : ['three' => 'Three phase']
            );

            $questions[] = $this->select(
                'motor_design',
                'Motor design',
                ['other_ac' => 'AC motor, not a universal AC/DC motor']
            );
        }

        $uses = $kind === 'single'
            ? [
                'listed_appliance' => 'For air conditioners, refrigerators, washing machines, or appliances of heading 85.09/85.16',
                'other' => 'General/other use',
            ]
            : [
                'appliance_8415_8418_8450' => 'For air conditioners, refrigerators, or washing machines',
                'appliance_8509_8516' => 'For appliances of heading 85.09 or 85.16',
                'vehicle87' => 'For Chapter 87 vehicles',
                'other' => 'General/other use',
            ];

        $questions[] = $this->number('rated_output_w', 'Motor OUTPUT power', 'W');
        $questions[] = $this->select('application_group', 'Intended application', $uses);
        $questions[] = $this->number('rated_voltage_v', 'Nominal voltage', 'V', false);
        $questions[] = $this->number('speed_rpm', 'Rotational speed', 'RPM', false);

        return $questions;
    }

    private function select(
        string $key,
        string $label,
        array $options,
        ?string $dependsOn = null,
        ?string $dependsValue = null,
        bool $required = true
    ): array {
        $question = compact('key', 'label', 'options', 'required') + [
            'type' => 'select',
        ];

        if ($dependsOn !== null) {
            $question['depends_on'] = $dependsOn;
            $question['depends_value'] = $dependsValue;
        }

        return $question;
    }

    private function number(
        string $key,
        string $label,
        string $unit,
        bool $required = true
    ): array {
        return compact('key', 'label', 'unit', 'required') + [
            'type' => 'number',
            'max' => 100000000,
        ];
    }
}
