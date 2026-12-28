<?php

namespace App\Services\Documents;

use Illuminate\Support\Str;

/**
 * Turns the ExportDocumentPayload (Maya's module output) into starting values
 * for the document form. Only reads from the payload; never writes to it.
 */
class DocumentPrefiller
{
    /**
     * Starting values for ANY document type. Fields without data stay empty (manual entry).
     *
     * @param  string|null  $referenceInvoice  number of the invoice already created for the same product (Packing List only)
     * @param  array<string, array{number: ?string, date: ?string}>  $supporting  latest invoice / packing list of the same product (PEB Draft only)
     * @return array<string, mixed>
     */
    public function forType(string $type, array $payload, ?string $referenceInvoice = null, array $supporting = []): array
    {
        return match ($type) {
            DocumentDefinitions::COMMERCIAL_INVOICE => $this->commercialInvoice($payload),
            DocumentDefinitions::PACKING_LIST => $this->packingList($payload, $referenceInvoice),
            DocumentDefinitions::SHIPPING_INSTRUCTION => $this->shippingInstruction($payload),
            DocumentDefinitions::PEB_DRAFT => $this->pebDraft($payload, $supporting),
            default => [],
        };
    }

    /**
     * PEB Draft starting values. Only data that really exists is filled in; everything that
     * Product Identification does not record stays empty for manual entry (never invented).
     *
     * @param  array<string, array{number: ?string, date: ?string}>  $supporting
     * @return array<string, mixed>
     */
    public function pebDraft(array $payload, array $supporting = []): array
    {
        $product = $payload['product'] ?? [];
        $exporter = $payload['exporter'] ?? [];
        $shipment = $payload['shipment_and_transaction'] ?? [];

        $identityType = $exporter['identity_type'] ?? null;
        $identityNumber = $exporter['identity_number'] ?? null;
        $buyerKnown = ! ($shipment['buyer_unknown'] ?? false);
        $invoice = $supporting[DocumentDefinitions::COMMERCIAL_INVOICE] ?? [];
        $packingList = $supporting[DocumentDefinitions::PACKING_LIST] ?? [];

        return [
            'peb_reference_number' => 'PEBD-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'peb_prepared_date' => now()->toDateString(),
            'customs_office' => '',

            'exporter_name' => $exporter['business_name'] ?? '',
            'exporter_address' => $exporter['business_address'] ?? '',
            'exporter_nib' => $identityType === 'NIB' ? $identityNumber : '',
            'exporter_npwp' => $identityType === 'NPWP' ? $identityNumber : '',

            'buyer_name' => $buyerKnown ? ($shipment['buyer_name'] ?? '') : '',
            'buyer_address' => $buyerKnown ? ($shipment['buyer_address'] ?? '') : '',
            'destination_country' => '',

            'product_name' => $product['name'] ?? '',
            'goods_description' => $product['description'] ?? '',
            // Verified code if available, otherwise the (unverified) candidate.
            'hs_code' => $product['hs_code_8'] ?? ($product['hs_code_8_candidate'] ?? ''),
            // Not recorded by Product Identification / ExportDocumentPayload. The exporter's country
            // is NOT assumed to be the origin of the goods, so the user must enter it (manual entry).
            'country_of_origin' => '',
            'origin_region' => '',
            'quantity' => $shipment['quantity'] ?? '',
            'unit' => $shipment['quantity_unit'] ?? '',
            'net_weight_kg' => $shipment['net_weight_kg'] ?? '',
            'gross_weight_kg' => $shipment['gross_weight_kg'] ?? '',
            'number_of_packages' => '',
            'package_type' => $shipment['packaging_type'] ?? '',

            'currency' => $shipment['currency'] ?? '',
            'unit_price' => $shipment['unit_price'] ?? '',
            'fob_value' => '',

            'port_of_loading' => '',
            'port_of_destination' => '',
            'export_date' => '',
            'transport_mode' => '',
            'vessel_name' => '',
            'voyage_number' => '',
            'container_numbers' => '',

            'incoterms' => $shipment['incoterm'] ?? '',
            'payment_method' => $shipment['payment_method'] ?? '',

            'invoice_number' => $invoice['number'] ?? '',
            'invoice_date' => $invoice['date'] ?? '',
            'packing_list_number' => $packingList['number'] ?? '',
            'packing_list_date' => $packingList['date'] ?? '',

            'export_permits' => '',
            'foreign_exchange_bank' => '',
            'additional_notes' => '',
        ];
    }

    /** @return array<string, mixed> */
    public function packingList(array $payload, ?string $referenceInvoice = null): array
    {
        $product = $payload['product'] ?? [];
        $exporter = $payload['exporter'] ?? [];
        $shipment = $payload['shipment_and_transaction'] ?? [];
        $buyerKnown = ! ($shipment['buyer_unknown'] ?? false);

        return [
            'packing_list_number' => 'PL-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'packing_list_date' => now()->toDateString(),
            'reference_invoice_number' => $referenceInvoice ?? '',

            'exporter_name' => $exporter['business_name'] ?? '',
            'exporter_address' => $exporter['business_address'] ?? '',
            'exporter_email' => $exporter['contact_email'] ?? '',
            'exporter_phone' => $exporter['contact_phone'] ?? '',

            'buyer_name' => $buyerKnown ? ($shipment['buyer_name'] ?? '') : '',
            'buyer_address' => $buyerKnown ? ($shipment['buyer_address'] ?? '') : '',
            'consignee_name' => '',
            'consignee_address' => '',

            'product_name' => $product['name'] ?? '',
            'product_description' => $product['description'] ?? '',
            'hs_code' => $product['hs_code_8'] ?? ($product['hs_code_8_candidate'] ?? ''),
            'quantity' => $shipment['quantity'] ?? '',
            'unit' => $shipment['quantity_unit'] ?? '',

            'number_of_packages' => '',
            'package_type' => $shipment['packaging_type'] ?? '',
            'net_weight_kg' => $shipment['net_weight_kg'] ?? '',
            'gross_weight_kg' => $shipment['gross_weight_kg'] ?? '',
            'length_cm' => $shipment['length_cm'] ?? '',
            'width_cm' => $shipment['width_cm'] ?? '',
            'height_cm' => $shipment['height_cm'] ?? '',
            'marks_and_numbers' => '',
        ];
    }

    /** @return array<string, mixed> */
    public function shippingInstruction(array $payload): array
    {
        $product = $payload['product'] ?? [];
        $exporter = $payload['exporter'] ?? [];
        $shipment = $payload['shipment_and_transaction'] ?? [];
        $buyerKnown = ! ($shipment['buyer_unknown'] ?? false);

        $contact = implode(' / ', array_filter([$exporter['contact_email'] ?? null, $exporter['contact_phone'] ?? null]));
        $goods = trim(implode(' - ', array_filter([$product['name'] ?? null, $product['description'] ?? null])));

        return [
            'si_number' => 'SI-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'si_date' => now()->toDateString(),
            'booking_number' => '',
            'shipping_date' => '',

            'shipper_name' => $exporter['business_name'] ?? '',
            'shipper_address' => $exporter['business_address'] ?? '',
            'shipper_contact' => $contact,

            'consignee_name' => $buyerKnown ? ($shipment['buyer_name'] ?? '') : '',
            'consignee_address' => $buyerKnown ? ($shipment['buyer_address'] ?? '') : '',
            'notify_name' => '',
            'notify_address' => '',

            'port_of_loading' => '',
            'port_of_destination' => '',
            'place_of_receipt' => '',
            'place_of_delivery' => '',
            'vessel_name' => '',
            'voyage_number' => '',

            'goods_description' => $goods,
            'hs_code' => $product['hs_code_8'] ?? ($product['hs_code_8_candidate'] ?? ''),
            'number_of_packages' => '',
            'package_type' => $shipment['packaging_type'] ?? '',
            'gross_weight_kg' => $shipment['gross_weight_kg'] ?? '',
            'measurement_cbm' => '',
            'container_information' => '',

            'freight_terms' => '',
            'shipping_instructions' => '',
        ];
    }

    /** @return array<string, mixed> field key => starting value */
    public function commercialInvoice(array $payload): array
    {
        $product = $payload['product'] ?? [];
        $exporter = $payload['exporter'] ?? [];
        $shipment = $payload['shipment_and_transaction'] ?? [];

        $identityType = $exporter['identity_type'] ?? null;
        $identityNumber = $exporter['identity_number'] ?? null;
        $buyerKnown = ! ($shipment['buyer_unknown'] ?? false);

        return [
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'invoice_date' => now()->toDateString(),
            'reference_number' => '',
            'currency' => $shipment['currency'] ?? '',

            'exporter_name' => $exporter['business_name'] ?? '',
            'exporter_address' => $exporter['business_address'] ?? '',
            'exporter_email' => $exporter['contact_email'] ?? '',
            'exporter_phone' => $exporter['contact_phone'] ?? '',
            'exporter_nib' => $identityType === 'NIB' ? $identityNumber : '',
            'exporter_npwp' => $identityType === 'NPWP' ? $identityNumber : '',

            'buyer_name' => $buyerKnown ? ($shipment['buyer_name'] ?? '') : '',
            'buyer_address' => $buyerKnown ? ($shipment['buyer_address'] ?? '') : '',
            'consignee_name' => '',
            'consignee_address' => '',

            'product_name' => $product['name'] ?? '',
            'product_description' => $product['description'] ?? '',
            // Verified code if available, otherwise the (unverified) candidate.
            'hs_code' => $product['hs_code_8'] ?? ($product['hs_code_8_candidate'] ?? ''),
            'country_of_origin' => 'Indonesia',
            'quantity' => $shipment['quantity'] ?? '',
            'unit' => $shipment['quantity_unit'] ?? '',
            'unit_price' => $shipment['unit_price'] ?? '',

            'incoterms' => $shipment['incoterm'] ?? '',
            'named_place' => $shipment['incoterm_place'] ?? '',
            'payment_method' => $shipment['payment_method'] ?? '',
            'payment_terms' => '',
            'port_of_loading' => '',
            'port_of_destination' => '',

            'discount' => '',
            'additional_charges' => '',
            'freight' => '',
            'insurance' => '',
        ];
    }

    /**
     * Which form fields really came from the product identification (not typed by the user
     * and not generated by the system). Used for the "Auto-filled" / "Manual entry" badges.
     *
     * @return array<int,string>
     */
    public function autofilledKeys(array $values): array
    {
        // Generated by the system or copied from other MAXPORT documents, so NOT "from the product identification".
        $systemGenerated = [
            'invoice_number', 'invoice_date', 'country_of_origin', 'packing_list_number', 'packing_list_date', 'si_number', 'si_date',
            'peb_reference_number', 'peb_prepared_date',
        ];

        return array_values(array_filter(
            array_keys($values),
            fn (string $key) => ! in_array($key, $systemGenerated, true)
                && $values[$key] !== null && trim((string) $values[$key]) !== ''
        ));
    }

    /** True when the HS code must be shown with a warning. */
    public function hsIsUnverified(array $payload): bool
    {
        $product = $payload['product'] ?? [];

        return empty($product['hs_code_8']) || ($product['hs_review_required'] ?? true);
    }
}
