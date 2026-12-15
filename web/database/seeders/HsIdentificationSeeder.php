<?php

namespace Database\Seeders;

use App\Services\Compliance\UsbCHsDataset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HsIdentificationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([
                ProductCatalogSeeder::class,
                ProductHsCandidateSeeder::class,
            ]);

            DB::table('hs_reference_datasets')->upsert(
                [[
                    'slug' => UsbCHsDataset::SLUG,
                    'payload' => json_encode(self::USB_C, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                ]],
                ['slug'],
                ['payload'],
            );
        });
    }

    private const array USB_C = [
        'product_schema' => [
            [
                'id' => 'product_type',
                'label' => 'Product Type',
                'example' => 'USB-C cable',
                'required' => true,
                'stage' => 'product_identification',
                'classification_relevance' => 'high',
            ],
            [
                'id' => 'connector_present',
                'label' => 'Connector Present',
                'example' => true,
                'required' => true,
                'stage' => 'classification',
                'classification_relevance' => 'high',
            ],
            [
                'id' => 'connector_type',
                'label' => 'Connector Type',
                'example' => 'USB-C to USB-C',
                'required' => true,
                'stage' => 'classification',
                'classification_relevance' => 'medium',
            ],
            [
                'id' => 'voltage_rating_v',
                'label' => 'Maximum Voltage Rating',
                'example' => 20,
                'unit' => 'V',
                'required' => true,
                'stage' => 'classification',
                'classification_relevance' => 'high',
            ],
            [
                'id' => 'telecommunication_use',
                'label' => 'Telecommunication Use',
                'example' => true,
                'required' => 'conditional',
                'stage' => 'classification',
                'classification_relevance' => 'high',
            ],
            [
                'id' => 'insulation_material',
                'label' => 'Insulation Material',
                'example' => 'PVC',
                'required' => 'conditional',
                'stage' => 'classification',
                'classification_relevance' => 'high',
            ],
            [
                'id' => 'flat_cable',
                'label' => 'Flat/Ribbon Cable',
                'example' => false,
                'required' => 'conditional',
                'stage' => 'classification',
                'classification_relevance' => 'medium',
            ],
            [
                'id' => 'core_diameter_mm',
                'label' => 'Core Diameter',
                'example' => 0.5,
                'unit' => 'mm',
                'required' => 'conditional',
                'stage' => 'classification',
                'classification_relevance' => 'high',
            ],
            [
                'id' => 'conductor_material',
                'label' => 'Conductor Material',
                'example' => 'Copper',
                'required' => 'conditional',
                'stage' => 'product_characteristics',
                'classification_relevance' => 'medium',
            ],
            [
                'id' => 'cable_length_m',
                'label' => 'Cable Length',
                'example' => 1,
                'unit' => 'm',
                'required' => false,
                'stage' => 'product_characteristics',
                'classification_relevance' => 'low',
            ],
            [
                'id' => 'data_transfer',
                'label' => 'Data Transfer Capability',
                'example' => true,
                'required' => false,
                'stage' => 'product_characteristics',
                'classification_relevance' => 'medium',
            ],
            [
                'id' => 'data_rate_gbps',
                'label' => 'Data Rate',
                'example' => 10,
                'unit' => 'Gbps',
                'required' => false,
                'stage' => 'product_characteristics',
                'classification_relevance' => 'low',
            ],
            [
                'id' => 'charging_power_w',
                'label' => 'Maximum Charging Power',
                'example' => 100,
                'unit' => 'W',
                'required' => false,
                'stage' => 'product_characteristics',
                'classification_relevance' => 'low',
            ],
            [
                'id' => 'intended_use',
                'label' => 'Intended Use',
                'example' => 'Charging and data transfer for consumer electronic devices',
                'required' => true,
                'stage' => 'compliance',
                'classification_relevance' => 'medium',
            ],
            [
                'id' => 'quantity_pcs',
                'label' => 'Quantity',
                'example' => 100,
                'unit' => 'pcs',
                'required' => true,
                'stage' => 'shipment',
                'classification_relevance' => 'none',
            ],
            [
                'id' => 'gross_weight_kg',
                'label' => 'Gross Weight',
                'example' => 5,
                'unit' => 'kg',
                'required' => true,
                'stage' => 'shipment',
                'classification_relevance' => 'none',
            ],
            [
                'id' => 'unit_value_idr',
                'label' => 'Unit Value',
                'example' => 50000,
                'unit' => 'IDR',
                'required' => true,
                'stage' => 'shipment',
                'classification_relevance' => 'none',
            ],
            [
                'id' => 'total_value_idr',
                'label' => 'Total Value',
                'example' => 5000000,
                'unit' => 'IDR',
                'required' => true,
                'stage' => 'shipment',
                'classification_relevance' => 'none',
            ],
            [
                'id' => 'origin',
                'label' => 'Origin',
                'example' => 'Batam, Indonesia',
                'required' => true,
                'stage' => 'shipment',
                'classification_relevance' => 'none',
            ],
            [
                'id' => 'destination',
                'label' => 'Destination',
                'example' => 'Singapore',
                'required' => true,
                'stage' => 'shipment',
                'classification_relevance' => 'none',
            ],
        ],
        'clarification_questions' => [
            [
                'id' => 'Q001',
                'stage' => 'classification',
                'attribute' => 'connector_present',
                'question' => 'Does the cable have a connector on either or both ends?',
                'answer_type' => 'boolean',
                'trigger' => 'product_type identified as insulated cable',
                'priority' => 1,
                'reason' => 'Distinguishes conductors with connectors under heading 8544.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q002',
                'stage' => 'classification',
                'attribute' => 'connector_type',
                'question' => 'What type of connector is attached to each end of the cable?',
                'answer_type' => 'text',
                'trigger' => 'connector_present == true',
                'priority' => 2,
                'reason' => 'Helps provide a more specific description of the product.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q003',
                'stage' => 'classification',
                'attribute' => 'voltage_rating_v',
                'question' => 'What is the maximum voltage rating of the cable?',
                'answer_type' => 'number',
                'unit' => 'V',
                'trigger' => 'connector_present == true',
                'priority' => 3,
                'reason' => 'Heading 8544.42 uses voltage thresholds and includes specific branches for low-voltage cables.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q004',
                'stage' => 'classification',
                'attribute' => 'telecommunication_use',
                'question' => 'Is this cable intended for telecommunications use? Please describe its function and the devices it connects.',
                'answer_type' => 'boolean_plus_text',
                'trigger' => 'voltage_rating_v <= 1000',
                'priority' => 4,
                'reason' => 'Some cable subheadings are differentiated based on their telecommunications use.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q005',
                'stage' => 'classification',
                'attribute' => 'insulation_material',
                'question' => 'What material is used for the cable\'s insulation or jacket?',
                'answer_type' => 'enum',
                'options' => [
                    'plastic',
                    'rubber',
                    'paper',
                    'other',
                    'unknown',
                ],
                'trigger' => 'classification branch requires insulation information',
                'priority' => 5,
                'reason' => 'Some subheadings differentiate cables based on their insulation material.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q006',
                'stage' => 'classification',
                'attribute' => 'core_diameter_mm',
                'question' => 'What is the diameter of the cable\'s conductor core in millimeters?',
                'answer_type' => 'number',
                'unit' => 'mm',
                'trigger' => 'plastic-insulated branch requiring core diameter',
                'priority' => 6,
                'reason' => 'Some subheadings differentiate cables based on conductor core diameter.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q007',
                'stage' => 'classification',
                'attribute' => 'flat_cable',
                'question' => 'Is the cable a flat cable or a flat ribbon/data cable?',
                'answer_type' => 'boolean',
                'trigger' => 'classification remains ambiguous',
                'priority' => 7,
                'reason' => 'Used as a clarification attribute when the product structure points to a flat data cable branch.',
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
            ],
            [
                'id' => 'Q008',
                'stage' => 'compliance',
                'attribute' => 'intended_use',
                'question' => 'What is the cable used for, and what devices will it connect?',
                'answer_type' => 'text',
                'trigger' => 'before Indonesian export restriction lookup',
                'priority' => 8,
                'reason' => 'Some export control provisions apply to specific product scopes and intended uses.',
                'source_ids' => [
                    'SRC-ID-LARTAS',
                ],
            ],
            [
                'id' => 'Q009',
                'stage' => 'shipment',
                'attribute' => 'quantity_pcs',
                'question' => 'How many cables will be shipped?',
                'answer_type' => 'integer',
                'trigger' => 'shipment setup',
                'priority' => 9,
                'reason' => 'Required for shipment and declaration data.',
                'source_ids' => [],
            ],
            [
                'id' => 'Q010',
                'stage' => 'shipment',
                'attribute' => 'gross_weight_kg',
                'question' => 'What is the total gross weight of the shipment?',
                'answer_type' => 'number',
                'unit' => 'kg',
                'trigger' => 'shipment setup',
                'priority' => 10,
                'reason' => 'Required for shipment and declaration data.',
                'source_ids' => [],
            ],
        ],
        'classification_rules' => [
            [
                'id' => 'CLS001',
                'condition' => 'product is an insulated electrical cable/conductor',
                'result' => [
                    'candidate_heading' => '8544',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS002',
                'condition' => 'connector_present == true AND voltage_rating_v <= 1000',
                'conditions' => [
                    'connector_present' => true,
                    'voltage_rating_v' => ['max' => 1000],
                ],
                'result' => [
                    'candidate_subheading' => '8544.42',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS003',
                'condition' => 'candidate_subheading == 8544.42 AND telecommunications_branch_applies',
                'result' => [
                    'next_action' => 'evaluate relevant 8544.42 subheadings',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS004',
                'condition' => 'plastic_insulation AND core_diameter_mm <= 5',
                'conditions' => [
                    'insulation_material' => 'plastic',
                    'core_diameter_mm' => ['max' => 5],
                ],
                'result' => [
                    'candidate_hs' => '8544.42.94',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS005',
                'condition' => 'plastic_insulation AND core_diameter_mm > 5 AND core_diameter_mm <= 19.5',
                'conditions' => [
                    'insulation_material' => 'plastic',
                    'core_diameter_mm' => ['gt' => 5, 'max' => 19.5],
                ],
                'result' => [
                    'candidate_hs' => '8544.42.95',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS006',
                'condition' => 'other_plastic_insulated_cable',
                'conditions' => [
                    'insulation_material' => 'plastic',
                    'core_diameter_mm' => ['gt' => 19.5],
                ],
                'result' => [
                    'candidate_hs' => '8544.42.96',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS007',
                'condition' => 'rubber_or_paper_insulation',
                'conditions' => [
                    'insulation_material' => ['in' => ['rubber', 'paper']],
                ],
                'result' => [
                    'candidate_hs' => '8544.42.97',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                ],
                'confidence' => 'candidate',
            ],
            [
                'id' => 'CLS008',
                'condition' => 'classification cannot be determined confidently from available attributes',
                'result' => [
                    'candidate_hs' => null,
                    'action' => 'request_more_information_or_official_classification',
                ],
                'source_ids' => [
                    'SRC-ID-BTKI',
                    'SRC-SG-RULING',
                ],
                'confidence' => 'needs_review',
            ],
        ],
        'indonesia_lartas_rules' => [
            [
                'id' => 'LRT001',
                'hs_scope' => 'ex 8544.42.99',
                'scope_description' => 'Kabel Power dengan Konektor untuk mesin ATM',
                'scope_type' => 'specific_goods',
                'generic_usb_cable_applies' => false,
                'status' => 'restricted_scope_requires_match',
                'action' => 'compare product intended_use and product description with the specific scope before applying the requirement',
                'source_ids' => [
                    'SRC-ID-LARTAS',
                ],
            ],
            [
                'id' => 'LRT002',
                'hs_scope' => '8544.42.*',
                'scope_description' => 'Generic HS family',
                'scope_type' => 'hs_family',
                'generic_usb_cable_applies' => 'unknown',
                'status' => 'lookup_required',
                'action' => 'perform current official export restriction lookup using the final candidate HS and product scope',
                'source_ids' => [
                    'SRC-ID-LARTAS',
                ],
            ],
        ],
        'singapore_import_rules' => [
            [
                'id' => 'SG001',
                'condition' => 'destination == Singapore',
                'action' => 'determine Singapore 8-digit HS/AHTN code',
                'source_ids' => [
                    'SRC-SG-HS',
                ],
            ],
            [
                'id' => 'SG002',
                'condition' => 'Singapore HS candidate exists',
                'action' => 'check HS/CA Product Code Checker',
                'source_ids' => [
                    'SRC-SG-HS',
                    'SRC-SG-CHECKER',
                ],
            ],
            [
                'id' => 'SG003',
                'condition' => 'HS/CA checker indicates controlled item',
                'action' => 'identify Competent Authority and obtain required authorisation/approval',
                'source_ids' => [
                    'SRC-SG-CONTROLLED',
                    'SRC-SG-CA',
                ],
            ],
            [
                'id' => 'SG004',
                'condition' => 'HS/CA checker indicates non-controlled item',
                'action' => 'continue normal import compliance checks',
                'source_ids' => [
                    'SRC-SG-CONTROLLED',
                    'SRC-SG-CA',
                ],
            ],
            [
                'id' => 'SG005',
                'condition' => 'classification remains uncertain',
                'action' => 'recommend official Singapore Customs classification ruling',
                'source_ids' => [
                    'SRC-SG-RULING',
                ],
            ],
        ],
        'evaluation_cases' => [
            [
                'id' => 'CASE001',
                'user_input' => 'Saya ingin ekspor 100 kabel USB-C dari Batam ke Singapura.',
                'expected_extraction' => [
                    'product_type' => 'USB-C cable',
                    'quantity_pcs' => 100,
                    'origin' => 'Batam, Indonesia',
                    'destination' => 'Singapore',
                ],
                'expected_missing_attributes' => [
                    'connector_present',
                    'connector_type',
                    'voltage_rating_v',
                    'telecommunication_use',
                    'insulation_material',
                    'core_diameter_mm',
                ],
                'expected_action' => 'ask_clarification',
            ],
            [
                'id' => 'CASE002',
                'user_input' => 'Saya mau kirim 100 USB-C to USB-C cable, panjang 1 meter, PVC, copper, 20 V, 100 W dari Batam ke Singapura.',
                'expected_extraction' => [
                    'product_type' => 'USB-C cable',
                    'connector_present' => true,
                    'connector_type' => 'USB-C to USB-C',
                    'voltage_rating_v' => 20,
                    'insulation_material' => 'PVC',
                    'conductor_material' => 'Copper',
                    'cable_length_m' => 1,
                    'charging_power_w' => 100,
                    'quantity_pcs' => 100,
                    'origin' => 'Batam, Indonesia',
                    'destination' => 'Singapore',
                ],
                'expected_missing_attributes' => [
                    'telecommunication_use',
                    'core_diameter_mm',
                ],
                'expected_action' => 'ask_clarification_before_final_candidate',
            ],
            [
                'id' => 'CASE003',
                'user_input' => 'Saya ingin ekspor kabel power dengan konektor untuk mesin ATM.',
                'expected_action' => 'flag_specific_export_restriction_scope',
                'reason' => 'The official Kemendag entry uses ex 8544.42.99 and specifically describes power cable with connector for ATM machines.',
                'source_ids' => [
                    'SRC-ID-LARTAS',
                ],
            ],
            [
                'id' => 'CASE004',
                'user_input' => 'Saya mau ekspor kabel USB-C biasa untuk charging HP.',
                'expected_action' => 'do_not_mark_lartas_from_category_alone',
                'required_action' => [
                    'determine_candidate_HS',
                    'perform_current_official_export_restriction_lookup',
                    'compare exact product scope',
                    'show source',
                ],
            ],
            [
                'id' => 'CASE005',
                'user_input' => 'Saya mau mengirim USB-C cable ke Singapore tetapi tidak tahu apakah barang ini controlled.',
                'expected_action' => [
                    'determine_or_request_Singapore_HS',
                    'check_HS_CA_Product_Code_Checker',
                    'identify_CA_if_controlled',
                ],
                'source_ids' => [
                    'SRC-SG-CHECKER',
                    'SRC-SG-CONTROLLED',
                    'SRC-SG-CA',
                ],
            ],
        ],
        'sources' => [
            [
                'id' => 'SRC-ID-BTKI',
                'country' => 'Indonesia',
                'authority' => 'Kementerian Keuangan / Direktorat Jenderal Bea dan Cukai',
                'topic' => 'BTKI / HS Classification',
                'url' => 'https://jdih.kemenkeu.go.id/',
                'use_for' => [
                    'HS classification',
                    'heading 8544',
                    'subheading structure',
                    'classification attributes',
                ],
            ],
            [
                'id' => 'SRC-ID-LARTAS',
                'country' => 'Indonesia',
                'authority' => 'Kementerian Perdagangan',
                'topic' => 'Export Restrictions / Lartas',
                'url' => 'https://jdih.kemendag.go.id/',
                'use_for' => [
                    'export prohibited/restricted goods',
                    'specific scope',
                    'export requirements',
                ],
            ],
            [
                'id' => 'SRC-SG-HS',
                'country' => 'Singapore',
                'authority' => 'Singapore Customs',
                'topic' => 'HS Classification',
                'url' => 'https://www.customs.gov.sg/doing-business/business-resources/hs-classification-of-goods/find-my-harmonised-system-code',
                'use_for' => [
                    'Singapore 8-digit HS',
                    'AHTN',
                    'HS classification guidance',
                ],
            ],
            [
                'id' => 'SRC-SG-CHECKER',
                'country' => 'Singapore',
                'authority' => 'Singapore Customs',
                'topic' => 'HS/CA Product Code Checker',
                'url' => 'https://www.customs.gov.sg/transaction/search-tools/hs-ca-product-code-checker/',
                'use_for' => [
                    'HS lookup',
                    'CA lookup',
                    'controlled goods check',
                ],
            ],
            [
                'id' => 'SRC-SG-CONTROLLED',
                'country' => 'Singapore',
                'authority' => 'Singapore Customs',
                'topic' => 'Controlled and Prohibited Goods',
                'url' => 'https://www.customs.gov.sg/businesses/importing-goods/import-procedures/controlled-prohibited-goods/',
                'use_for' => [
                    'controlled goods',
                    'prohibited goods',
                    'import authorisation',
                ],
            ],
            [
                'id' => 'SRC-SG-CA',
                'country' => 'Singapore',
                'authority' => 'Singapore Customs',
                'topic' => 'Competent Authorities',
                'url' => 'https://www.customs.gov.sg/doing-business/quick-links-for-traders/tradenet/competent-authorities-requirements-for-controlled-items/competent-authorities-requirements-for-controlled-items-overview',
                'use_for' => [
                    'CA identification',
                    'TradeNet requirements',
                    'controlled item requirements',
                ],
            ],
            [
                'id' => 'SRC-SG-RULING',
                'country' => 'Singapore',
                'authority' => 'Singapore Customs',
                'topic' => 'Customs Classification Ruling',
                'url' => 'https://www.customs.gov.sg/doing-business/business-resources/hs-classification-of-goods/application-for-customs-ruling-on-classification-of-goods/',
                'use_for' => [
                    'official classification ruling',
                    'classification uncertainty',
                ],
            ],
        ],
    ];
}
