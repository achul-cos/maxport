<?php

namespace App\Services\Documents;

use Illuminate\Support\Str;

/**
 * Turns the ExportDocumentPayload (Maya's module output) into starting values
 * for the document form. Only reads from the payload; never writes to it.
 */
class DocumentPrefiller
{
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

    /** True when the HS code must be shown with a warning. */
    public function hsIsUnverified(array $payload): bool
    {
        $product = $payload['product'] ?? [];

        return empty($product['hs_code_8']) || ($product['hs_review_required'] ?? true);
    }
}
