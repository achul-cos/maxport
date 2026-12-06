<?php

namespace App\Services\Documents;

use Illuminate\Validation\Rule;

/**
 * Single place that describes every document type: its label, template file,
 * form sections/fields and validation rules. Each document has its OWN field
 * list (they are not one shared form).
 *
 * Stage 1 only implements Commercial Invoice. The other three are listed as
 * not available yet so the UI can show them honestly as "coming soon".
 */
class DocumentDefinitions
{
    public const COMMERCIAL_INVOICE = 'commercial_invoice';

    public const CURRENCIES = ['IDR' => 'IDR', 'USD' => 'USD', 'SGD' => 'SGD'];
    public const UNITS = ['PCS' => 'PCS', 'KG' => 'KG', 'BOX' => 'BOX', 'SET' => 'SET', 'CARTON' => 'CARTON', 'UNIT' => 'UNIT'];
    public const INCOTERMS = [
        'EXW' => 'EXW', 'FCA' => 'FCA', 'CPT' => 'CPT', 'CIP' => 'CIP', 'DAP' => 'DAP', 'DPU' => 'DPU',
        'DDP' => 'DDP', 'FAS' => 'FAS', 'FOB' => 'FOB', 'CFR' => 'CFR', 'CIF' => 'CIF',
    ];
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
            ],
            'packing_list' => [
                'label' => 'Packing List', 'description' => 'Goods and packaging details.',
                'available' => false, 'template' => null,
            ],
            'shipping_instruction' => [
                'label' => 'Shipping Instruction', 'description' => 'Shipping instructions for the carrier or forwarder.',
                'available' => false, 'template' => null,
            ],
            'peb_draft' => [
                'label' => 'PEB Draft (Pemberitahuan Ekspor Barang)',
                'description' => 'Data preparation draft only. Not an official customs document.',
                'available' => false, 'template' => null,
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

    public static function rules(string $type): array
    {
        $rules = [];
        foreach (self::fields($type) as $key => $field) {
            $rule = [$field['required'] ? 'required' : 'nullable'];
            $rule = array_merge($rule, $field['rules'] ?? []);
            if (($field['input'] ?? '') === 'select') {
                $rule[] = Rule::in(array_keys($field['options']));
            }
            $rules[$key] = $rule;
        }

        return $rules;
    }

    public static function messages(string $type): array
    {
        return [
            'exporter_nib.required_without' => 'Provide at least one of NIB or NPWP.',
            'exporter_npwp.required_without' => 'Provide at least one of NIB or NPWP.',
            'consignee_address.required_with' => 'Consignee address is required when a consignee name is given.',
            'hs_code.regex' => 'HS Code must be exactly 8 digits (e.g. 85167910).',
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
}
