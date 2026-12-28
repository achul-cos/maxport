<?php

namespace App\Services\Documents;

use Illuminate\Validation\Rule;

/**
 * Single place that describes every document type: its label, template file,
 * form sections/fields and validation rules. Each document has its OWN field
 * list (they are not one shared form).
 *
 * All four document types are implemented. A future type can still be listed
 * with 'available' => false; the UI then shows it honestly as "coming soon".
 *
 * PEB Draft is a DATA PREPARATION sheet only: it is not an official customs
 * document, has no official registration number and is never sent to Customs.
 */
class DocumentDefinitions
{
    public const COMMERCIAL_INVOICE = 'commercial_invoice';
    public const PACKING_LIST = 'packing_list';
    public const SHIPPING_INSTRUCTION = 'shipping_instruction';
    public const PEB_DRAFT = 'peb_draft';

    /** Mandatory marker shown on the PEB Draft form, preview and DOCX. */
    public const PEB_MARKER = 'DRAFT PERSIAPAN DATA PEB – BUKAN DOKUMEN RESMI BEA CUKAI';

    /** Document statuses stored in export_documents.status (used by the History filter). */
    public const STATUSES = ['draft' => 'Draft', 'generated' => 'Generated', 'failed' => 'Failed'];

    public const CURRENCIES = ['IDR' => 'IDR', 'USD' => 'USD', 'SGD' => 'SGD'];
    public const UNITS = ['PCS' => 'PCS', 'KG' => 'KG', 'BOX' => 'BOX', 'SET' => 'SET', 'CARTON' => 'CARTON', 'UNIT' => 'UNIT'];
    public const INCOTERMS = [
        'EXW' => 'EXW', 'FCA' => 'FCA', 'CPT' => 'CPT', 'CIP' => 'CIP', 'DAP' => 'DAP', 'DPU' => 'DPU',
        'DDP' => 'DDP', 'FAS' => 'FAS', 'FOB' => 'FOB', 'CFR' => 'CFR', 'CIF' => 'CIF',
    ];
    // Values are the same codes Maya's Product Identification stores (packaging_type).
    public const PACKAGE_TYPES = [
        'karton' => 'Carton', 'palet' => 'Pallet', 'peti' => 'Crate', 'karung' => 'Sack / Bag', 'lainnya' => 'Other',
    ];
    public const FREIGHT_TERMS = ['PREPAID' => 'Freight Prepaid', 'COLLECT' => 'Freight Collect'];
    public const TRANSPORT_MODES = ['SEA' => 'Sea', 'AIR' => 'Air', 'LAND' => 'Land', 'OTHER' => 'Other'];
    public const PAYMENT_METHODS = [
        'TT' => 'Telegraphic Transfer (T/T)', 'LC' => 'Letter of Credit (L/C)',
        'DP' => 'Documents against Payment (D/P)', 'OPEN_ACCOUNT' => 'Open Account', 'OTHER' => 'Other',
    ];

    public static function all(): array
    {
        return [
            self::COMMERCIAL_INVOICE => [
                'label' => 'Commercial Invoice',
                'description' => 'Trade document with seller, buyer, goods, prices and trade terms.',
                'available' => true,
                'template' => 'commercial_invoice.docx',
                'number_field' => 'invoice_number',
                'date_field' => 'invoice_date',
                'paper' => 'documents.partials.invoice-paper',
                'row_key' => 'item_no',
                'prefix' => 'INV',
            ],
            self::PACKING_LIST => [
                'label' => 'Packing List',
                'description' => 'Goods, packages, weights and dimensions of the shipment.',
                'available' => true,
                'template' => 'packing_list.docx',
                'number_field' => 'packing_list_number',
                'date_field' => 'packing_list_date',
                'paper' => 'documents.partials.packing-list-paper',
                'row_key' => 'item_no',
                'prefix' => 'PL',
            ],
            self::SHIPPING_INSTRUCTION => [
                'label' => 'Shipping Instruction',
                'description' => 'Instructions for the carrier or freight forwarder.',
                'available' => true,
                'template' => 'shipping_instruction.docx',
                'number_field' => 'si_number',
                'date_field' => 'si_date',
                'paper' => 'documents.partials.shipping-instruction-paper',
                'row_key' => null,
                'prefix' => 'SI',
            ],
            self::PEB_DRAFT => [
                'label' => 'PEB Draft (Pemberitahuan Ekspor Barang)',
                'description' => 'Data preparation draft only. Not an official customs document.',
                'available' => true,
                'template' => 'peb_draft.docx',
                // Internal MAXPORT reference. It is NOT a PEB registration number (nomor pendaftaran).
                'number_field' => 'peb_reference_number',
                'date_field' => 'peb_prepared_date',
                'paper' => 'documents.partials.peb-draft-paper',
                'row_key' => null,
                'prefix' => 'PEBD',
                'notice' => self::PEB_MARKER.'. This sheet only helps you prepare export declaration data. '
                    .'MAXPORT does not submit anything to Customs (DJBC), does not create an official PEB registration number '
                    .'and does not calculate official duties, taxes or export levies. If you follow the BC 3.0 data elements or any '
                    .'regional rule (for example for Batam), verify that they apply to your shipment under the customs regulations in force.',
            ],
        ];
    }

    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    /** Returns the definition only if the type exists AND is implemented. */
    public static function available(string $type): ?array
    {
        $definition = self::get($type);

        return ($definition && $definition['available']) ? $definition : null;
    }

    public static function sections(string $type): array
    {
        return match ($type) {
            self::COMMERCIAL_INVOICE => self::invoiceSections(),
            self::PACKING_LIST => self::packingListSections(),
            self::SHIPPING_INSTRUCTION => self::shippingInstructionSections(),
            self::PEB_DRAFT => self::pebDraftSections(),
            default => [],
        };
    }

    /** Flat list: field key => field definition. */
    public static function fields(string $type): array
    {
        $flat = [];
        foreach (self::sections($type) as $section) {
            foreach ($section['fields'] as $key => $field) {
                $flat[$key] = $field;
            }
        }

        return $flat;
    }

    /**
     * Validation rules.
     * $draft = true  -> "Save Draft": nothing is mandatory, only the format of what is typed is checked.
     * $draft = false -> "Generate DOCX": every required field must be present.
     */
    public static function rules(string $type, bool $draft = false): array
    {
        $rules = [];
        foreach (self::fields($type) as $key => $field) {
            $extra = $field['rules'] ?? [];
            if ($draft) {
                $extra = array_values(array_filter($extra, fn (string $r) => ! str_starts_with($r, 'required')
                    && ! preg_match('/^(gte|gt|lte|lt|same|different):[a-z_]/i', $r)));
                $rule = array_merge(['nullable'], $extra);
            } else {
                $rule = array_merge([$field['required'] ? 'required' : 'nullable'], $extra);
            }
            if (($field['input'] ?? '') === 'select') {
                $rule[] = Rule::in(array_keys($field['options']));
            }
            $rules[$key] = $rule;
        }

        return $rules;
    }

    /**
     * Cross-field completion rules, shared by the server (completion()) and the editor JavaScript.
     *  either: at least one of the fields is needed            [[key, key, label], ...]
     *  pairs : when the first field is filled the second is needed [[trigger, dependent, label], ...]
     *
     * @return array{either: array<int,array<int,string>>, pairs: array<int,array<int,string>>}
     */
    public static function completionRules(string $type): array
    {
        return match ($type) {
            self::COMMERCIAL_INVOICE => [
                'either' => [['exporter_nib', 'exporter_npwp', 'NIB or NPWP']],
                'pairs' => [['consignee_name', 'consignee_address', 'Consignee Address']],
            ],
            self::PACKING_LIST => [
                'either' => [],
                'pairs' => [['consignee_name', 'consignee_address', 'Consignee Address']],
            ],
            self::SHIPPING_INSTRUCTION => [
                'either' => [],
                'pairs' => [['notify_name', 'notify_address', 'Notify Party Address']],
            ],
            self::PEB_DRAFT => [
                'either' => [['exporter_nib', 'exporter_npwp', 'NIB or NPWP']],
                'pairs' => [],
            ],
            default => ['either' => [], 'pairs' => []],
        };
    }

    /**
     * How complete is a document? Counts every required field plus the cross-field rules above.
     *
     * @return array{total:int, done:int, percent:int, missing:array<int,string>, complete:bool}
     */
    public static function completion(string $type, array $data): array
    {
        $filled = fn (mixed $v): bool => is_string($v) ? trim($v) !== '' : ($v !== null && $v !== '');
        $total = 0;
        $done = 0;
        $missing = [];

        foreach (self::fields($type) as $key => $field) {
            if (! $field['required']) {
                continue;
            }
            $total++;
            if ($filled($data[$key] ?? null)) {
                $done++;
            } else {
                $missing[] = $field['label'];
            }
        }

        $rules = self::completionRules($type);

        foreach ($rules['either'] as [$a, $b, $label]) {
            $total++;
            if ($filled($data[$a] ?? null) || $filled($data[$b] ?? null)) {
                $done++;
            } else {
                $missing[] = $label;
            }
        }

        foreach ($rules['pairs'] as [$trigger, $dependent, $label]) {
            if ($filled($data[$trigger] ?? null)) {
                $total++;
                if ($filled($data[$dependent] ?? null)) {
                    $done++;
                } else {
                    $missing[] = $label;
                }
            }
        }

        return [
            'total' => $total,
            'done' => $done,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'missing' => $missing,
            'complete' => $missing === [],
        ];
    }

    public static function messages(string $type): array
    {
        return [
            'exporter_nib.required_without' => 'Provide at least one of NIB or NPWP.',
            'exporter_npwp.required_without' => 'Provide at least one of NIB or NPWP.',
            'consignee_address.required_with' => 'Consignee address is required when a consignee name is given.',
            'hs_code.regex' => 'HS Code must be exactly 8 digits (e.g. 85167910).',
            'gross_weight_kg.gte' => 'Gross weight must not be less than net weight.',
            'notify_address.required_with' => 'Notify party address is required when a notify party name is given.',
        ];
    }

    private static function invoiceSections(): array
    {
        return [
            [
                'title' => 'A. Document Information',
                'fields' => [
                    'invoice_number' => ['label' => 'Invoice Number', 'input' => 'text', 'required' => true, 'rules' => ['string', 'max:50']],
                    'invoice_date' => ['label' => 'Invoice Date', 'input' => 'date', 'required' => true, 'rules' => ['date']],
                    'reference_number' => ['label' => 'Reference Number', 'input' => 'text', 'required' => false, 'rules' => ['string', 'max:100']],
                    'currency' => ['label' => 'Currency', 'input' => 'select', 'required' => true, 'options' => self::CURRENCIES],
                ],
            ],
            [
                'title' => 'B. Exporter (Seller)',
                'fields' => [
                    'exporter_name' => ['label' => 'Business Name', 'input' => 'text', 'required' => true, 'rules' => ['string', 'max:255']],
                    'exporter_address' => ['label' => 'Business Address', 'input' => 'textarea', 'required' => true, 'rules' => ['string', 'max:1000'], 'full' => true],
                    'exporter_email' => ['label' => 'Email', 'input' => 'email', 'required' => true, 'rules' => ['email', 'max:255']],
                    'exporter_phone' => ['label' => 'Phone', 'input' => 'text', 'required' => false, 'rules' => ['string', 'max:50']],
                    'exporter_nib' => ['label' => 'NIB', 'input' => 'text', 'required' => false, 'rules' => ['required_without:exporter_npwp', 'string', 'max:50']],
                    'exporter_npwp' => ['label' => 'NPWP', 'input' => 'text', 'required' => false, 'rules' => ['required_without:exporter_nib', 'string', 'max:50']],
                ],
            ],
            [
                'title' => 'C. Buyer and Consignee',
                'fields' => [
                    'buyer_name' => ['label' => 'Buyer / Importer Name', 'input' => 'text', 'required' => true, 'rules' => ['string', 'max:255']],
                    'buyer_address' => ['label' => 'Buyer Address', 'input' => 'textarea', 'required' => true, 'rules' => ['string', 'max:1000'], 'full' => true],
                    'consignee_name' => ['label' => 'Consignee Name (if different from buyer)', 'input' => 'text', 'required' => false, 'rules' => ['string', 'max:255']],
                    'consignee_address' => ['label' => 'Consignee Address', 'input' => 'textarea', 'required' => false, 'rules' => ['required_with:consignee_name', 'string', 'max:1000'], 'full' => true],
                ],
            ],
            [
                'title' => 'D. Goods',
                'fields' => [
                    'product_name' => ['label' => 'Product Name', 'input' => 'text', 'required' => true, 'rules' => ['string', 'max:255']],
                    'product_description' => ['label' => 'Product Description', 'input' => 'textarea', 'required' => true, 'rules' => ['string', 'max:3000'], 'full' => true],
                    'hs_code' => ['label' => 'HS Code (8 digits)', 'input' => 'text', 'required' => false, 'rules' => ['regex:/^[0-9]{8}$/']],
                    'country_of_origin' => ['label' => 'Country of Origin', 'input' => 'text', 'required' => true, 'rules' => ['string', 'max:100']],
                    'quantity' => ['label' => 'Quantity', 'input' => 'number', 'required' => true, 'rules' => ['numeric', 'gt:0', 'max:1000000000']],
                    'unit' => ['label' => 'Unit', 'input' => 'select', 'required' => true, 'options' => self::UNITS],
                    'unit_price' => ['label' => 'Unit Price', 'input' => 'number', 'required' => true, 'rules' => ['numeric', 'min:0', 'max:1000000000000']],
                ],
            ],
            [
                'title' => 'E. Trade Terms',
                'fields' => [
                    'incoterms' => ['label' => 'Incoterms', 'input' => 'select', 'required' => true, 'options' => self::INCOTERMS],
                    'named_place' => ['label' => 'Named Place / Port', 'input' => 'text', 'required' => true, 'rules' => ['string', 'max:255']],
                    'payment_method' => ['label' => 'Payment Method', 'input' => 'select', 'required' => true, 'options' => self::PAYMENT_METHODS],
                    'payment_terms' => ['label' => 'Payment Terms', 'input' => 'text', 'required' => false, 'rules' => ['string', 'max:255']],
                    'port_of_loading' => ['label' => 'Port of Loading', 'input' => 'text', 'required' => false, 'rules' => ['string', 'max:255']],
                    'port_of_destination' => ['label' => 'Port of Destination', 'input' => 'text', 'required' => false, 'rules' => ['string', 'max:255']],
                ],
            ],
            [
                'title' => 'F. Additional Amounts (leave empty if not used)',
                'fields' => [
                    'discount' => ['label' => 'Discount', 'input' => 'number', 'required' => false, 'rules' => ['numeric', 'min:0', 'max:1000000000000']],
                    'additional_charges' => ['label' => 'Additional Charges', 'input' => 'number', 'required' => false, 'rules' => ['numeric', 'min:0', 'max:1000000000000']],
                    'freight' => ['label' => 'Freight', 'input' => 'number', 'required' => false, 'rules' => ['numeric', 'min:0', 'max:1000000000000']],
                    'insurance' => ['label' => 'Insurance', 'input' => 'number', 'required' => false, 'rules' => ['numeric', 'min:0', 'max:1000000000000']],
                ],
            ],
        ];
    }

    /** Tiny helper so the field lists below stay readable. */
    private static function field(string $label, string $input = 'text', bool $required = false, array $rules = [], array $extra = []): array
    {
        return array_merge(['label' => $label, 'input' => $input, 'required' => $required, 'rules' => $rules], $extra);
    }

    private static function packingListSections(): array
    {
        $f = fn (...$a) => self::field(...$a);

        return [
            ['title' => 'A. Document Information', 'fields' => [
                'packing_list_number' => $f('Packing List Number', 'text', true, ['string', 'max:50']),
                'packing_list_date' => $f('Packing List Date', 'date', true, ['date']),
                'reference_invoice_number' => $f('Reference Invoice Number', 'text', false, ['string', 'max:100']),
            ]],
            ['title' => 'B. Exporter', 'fields' => [
                'exporter_name' => $f('Business Name', 'text', true, ['string', 'max:255']),
                'exporter_address' => $f('Business Address', 'textarea', true, ['string', 'max:1000'], ['full' => true]),
                'exporter_email' => $f('Email', 'email', false, ['email', 'max:255']),
                'exporter_phone' => $f('Phone', 'text', false, ['string', 'max:50']),
            ]],
            ['title' => 'C. Buyer and Consignee', 'fields' => [
                'buyer_name' => $f('Buyer / Importer Name', 'text', true, ['string', 'max:255']),
                'buyer_address' => $f('Buyer Address', 'textarea', true, ['string', 'max:1000'], ['full' => true]),
                'consignee_name' => $f('Consignee Name (if different from buyer)', 'text', false, ['string', 'max:255']),
                'consignee_address' => $f('Consignee Address', 'textarea', false, ['required_with:consignee_name', 'string', 'max:1000'], ['full' => true]),
            ]],
            ['title' => 'D. Goods', 'fields' => [
                'product_name' => $f('Product Name', 'text', true, ['string', 'max:255']),
                'product_description' => $f('Product Description', 'textarea', true, ['string', 'max:3000'], ['full' => true]),
                'hs_code' => $f('HS Code (8 digits)', 'text', false, ['regex:/^[0-9]{8}$/']),
                'quantity' => $f('Quantity', 'number', true, ['numeric', 'gt:0', 'max:1000000000']),
                'unit' => $f('Unit', 'select', true, [], ['options' => self::UNITS]),
            ]],
            ['title' => 'E. Packaging, Weights and Dimensions', 'fields' => [
                'number_of_packages' => $f('Number of Packages', 'number', true, ['integer', 'min:1', 'max:1000000']),
                'package_type' => $f('Package Type', 'select', true, [], ['options' => self::PACKAGE_TYPES]),
                'net_weight_kg' => $f('Net Weight (kg)', 'number', true, ['numeric', 'gt:0', 'max:999999999']),
                'gross_weight_kg' => $f('Gross Weight (kg)', 'number', true, ['numeric', 'gte:net_weight_kg', 'max:999999999']),
                'length_cm' => $f('Package Length (cm)', 'number', false, ['numeric', 'gt:0', 'max:999999']),
                'width_cm' => $f('Package Width (cm)', 'number', false, ['numeric', 'gt:0', 'max:999999']),
                'height_cm' => $f('Package Height (cm)', 'number', false, ['numeric', 'gt:0', 'max:999999']),
                'marks_and_numbers' => $f('Marks and Numbers', 'textarea', false, ['string', 'max:500'], ['full' => true]),
            ]],
        ];
    }

    private static function shippingInstructionSections(): array
    {
        $f = fn (...$a) => self::field(...$a);

        return [
            ['title' => 'A. Document Information', 'fields' => [
                'si_number' => $f('Shipping Instruction Number', 'text', true, ['string', 'max:50']),
                'si_date' => $f('Date', 'date', true, ['date']),
                'booking_number' => $f('Booking Number', 'text', false, ['string', 'max:100']),
                'shipping_date' => $f('Shipping Date', 'date', false, ['date']),
            ]],
            ['title' => 'B. Shipper', 'fields' => [
                'shipper_name' => $f('Shipper Name', 'text', true, ['string', 'max:255']),
                'shipper_address' => $f('Shipper Address', 'textarea', true, ['string', 'max:1000'], ['full' => true]),
                'shipper_contact' => $f('Shipper Contact (email / phone)', 'text', false, ['string', 'max:255']),
            ]],
            ['title' => 'C. Consignee and Notify Party', 'fields' => [
                'consignee_name' => $f('Consignee Name', 'text', true, ['string', 'max:255']),
                'consignee_address' => $f('Consignee Address', 'textarea', true, ['string', 'max:1000'], ['full' => true]),
                'notify_name' => $f('Notify Party Name', 'text', false, ['string', 'max:255']),
                'notify_address' => $f('Notify Party Address', 'textarea', false, ['required_with:notify_name', 'string', 'max:1000'], ['full' => true]),
            ]],
            ['title' => 'D. Routing', 'fields' => [
                'port_of_loading' => $f('Port of Loading', 'text', true, ['string', 'max:255']),
                'port_of_destination' => $f('Port of Destination', 'text', true, ['string', 'max:255']),
                'place_of_receipt' => $f('Place of Receipt', 'text', false, ['string', 'max:255']),
                'place_of_delivery' => $f('Place of Delivery', 'text', false, ['string', 'max:255']),
                'vessel_name' => $f('Vessel Name', 'text', false, ['string', 'max:255']),
                'voyage_number' => $f('Voyage Number', 'text', false, ['string', 'max:100']),
            ]],
            ['title' => 'E. Cargo', 'fields' => [
                'goods_description' => $f('Description of Goods', 'textarea', true, ['string', 'max:3000'], ['full' => true]),
                'hs_code' => $f('HS Code (8 digits)', 'text', false, ['regex:/^[0-9]{8}$/']),
                'number_of_packages' => $f('Number of Packages', 'number', true, ['integer', 'min:1', 'max:1000000']),
                'package_type' => $f('Package Type', 'select', true, [], ['options' => self::PACKAGE_TYPES]),
                'gross_weight_kg' => $f('Gross Weight (kg)', 'number', true, ['numeric', 'gt:0', 'max:999999999']),
                'measurement_cbm' => $f('Measurement / Volume (m3)', 'number', false, ['numeric', 'gt:0', 'max:999999']),
                'container_information' => $f('Container Information', 'textarea', false, ['string', 'max:1000'], ['full' => true]),
            ]],
            ['title' => 'F. Terms and Instructions', 'fields' => [
                'freight_terms' => $f('Freight Terms', 'select', false, [], ['options' => self::FREIGHT_TERMS]),
                'shipping_instructions' => $f('Shipping Instructions', 'textarea', false, ['string', 'max:2000'], ['full' => true]),
            ]],
        ];
    }

    /**
     * PEB Draft: data needed to PREPARE an export declaration. Fields that Product Identification
     * does not record (destination country, country of origin, ports, export date, packages, ...)
     * are manual entry. Nothing here is an official customs value.
     */
    private static function pebDraftSections(): array
    {
        $f = fn (...$a) => self::field(...$a);

        return [
            ['title' => 'A. Draft Information', 'fields' => [
                'peb_reference_number' => $f('Internal Draft Reference', 'text', true, ['string', 'max:50'],
                    ['hint' => 'MAXPORT reference only. This is NOT an official PEB registration number.']),
                'peb_prepared_date' => $f('Preparation Date', 'date', true, ['date']),
                'customs_office' => $f('Customs Office of Loading (Kantor Pabean Muat)', 'text', false, ['string', 'max:255'],
                    ['hint' => 'Fill in if known. Confirm it with your customs broker / PPJK.']),
            ]],
            ['title' => 'B. Exporter', 'fields' => [
                'exporter_name' => $f('Exporter Name', 'text', true, ['string', 'max:255']),
                'exporter_address' => $f('Exporter Address', 'textarea', true, ['string', 'max:1000'], ['full' => true]),
                'exporter_nib' => $f('NIB', 'text', false, ['required_without:exporter_npwp', 'string', 'max:50']),
                'exporter_npwp' => $f('NPWP', 'text', false, ['required_without:exporter_nib', 'string', 'max:50']),
            ]],
            ['title' => 'C. Buyer / Consignee', 'fields' => [
                'buyer_name' => $f('Buyer / Consignee Name', 'text', true, ['string', 'max:255']),
                'buyer_address' => $f('Buyer / Consignee Address', 'textarea', true, ['string', 'max:1000'], ['full' => true]),
                'destination_country' => $f('Destination Country', 'text', true, ['string', 'max:100'],
                    ['hint' => 'Not recorded by Product Identification. Enter it manually.']),
            ]],
            ['title' => 'D. Goods', 'fields' => [
                'product_name' => $f('Product Name', 'text', true, ['string', 'max:255']),
                'goods_description' => $f('Description of Goods', 'textarea', true, ['string', 'max:3000'], ['full' => true]),
                'hs_code' => $f('HS Code (8 digits)', 'text', true, ['regex:/^[0-9]{8}$/'],
                    ['hint' => 'A candidate from Product Identification must be verified before official use.']),
                'country_of_origin' => $f('Country of Origin', 'text', true, ['string', 'max:100'],
                    ['hint' => 'Not recorded by Product Identification. The exporter\'s country is not automatically the origin of the goods; enter it manually.']),
                'origin_region' => $f('Region of Origin of Goods (Daerah Asal Barang)', 'text', false, ['string', 'max:255']),
                'quantity' => $f('Quantity', 'number', true, ['numeric', 'gt:0', 'max:1000000000']),
                'unit' => $f('Unit', 'select', true, [], ['options' => self::UNITS]),
                'net_weight_kg' => $f('Net Weight (kg)', 'number', true, ['numeric', 'gt:0', 'max:999999999']),
                'gross_weight_kg' => $f('Gross Weight (kg)', 'number', true, ['numeric', 'gte:net_weight_kg', 'max:999999999']),
                'number_of_packages' => $f('Number of Packages', 'number', true, ['integer', 'min:1', 'max:1000000']),
                'package_type' => $f('Package Type', 'select', true, [], ['options' => self::PACKAGE_TYPES]),
            ]],
            ['title' => 'E. Export Value', 'fields' => [
                'currency' => $f('Currency', 'select', true, [], ['options' => self::CURRENCIES]),
                'unit_price' => $f('Unit Price', 'number', true, ['numeric', 'min:0', 'max:1000000000000']),
                'fob_value' => $f('FOB Value (if known)', 'number', false, ['numeric', 'min:0', 'max:1000000000000'],
                    ['hint' => 'Leave empty if you do not have the supporting data. MAXPORT does not estimate it.']),
            ]],
            ['title' => 'F. Shipment', 'fields' => [
                'port_of_loading' => $f('Port of Loading', 'text', true, ['string', 'max:255']),
                'port_of_destination' => $f('Port of Destination', 'text', true, ['string', 'max:255']),
                'export_date' => $f('Planned Export Date', 'date', true, ['date']),
                'transport_mode' => $f('Mode of Transport', 'select', false, [], ['options' => self::TRANSPORT_MODES]),
                'vessel_name' => $f('Means of Transport (vessel / flight)', 'text', false, ['string', 'max:255']),
                'voyage_number' => $f('Voyage / Flight Number', 'text', false, ['string', 'max:100']),
                'container_numbers' => $f('Container Number(s)', 'textarea', false, ['string', 'max:1000'], ['full' => true]),
            ]],
            ['title' => 'G. Transaction', 'fields' => [
                'incoterms' => $f('Incoterms', 'select', true, [], ['options' => self::INCOTERMS]),
                'payment_method' => $f('Payment Method', 'select', true, [], ['options' => self::PAYMENT_METHODS]),
            ]],
            ['title' => 'H. Supporting Documents', 'fields' => [
                'invoice_number' => $f('Commercial Invoice Number', 'text', false, ['string', 'max:100']),
                'invoice_date' => $f('Commercial Invoice Date', 'date', false, ['date']),
                'packing_list_number' => $f('Packing List Number', 'text', false, ['string', 'max:100']),
                'packing_list_date' => $f('Packing List Date', 'date', false, ['date']),
            ]],
            ['title' => 'I. Additional Information (optional)', 'fields' => [
                'export_permits' => $f('Export Permits / Licences', 'textarea', false, ['string', 'max:1000'], ['full' => true]),
                'foreign_exchange_bank' => $f('Foreign Exchange Bank (Bank Devisa)', 'text', false, ['string', 'max:255']),
                'additional_notes' => $f('Other Notes', 'textarea', false, ['string', 'max:2000'], ['full' => true]),
            ]],
        ];
    }
}
