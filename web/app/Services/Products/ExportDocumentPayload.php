<?php

namespace App\Services\Products;

use App\Models\Product;

/** Data produk dan profil eksportir untuk mengisi dokumen. Tidak memuat data pembeli. */
class ExportDocumentPayload
{
    public function forUser(int $userId, string $productId): array
    {
        return $this->make(
            Product::with(['type.category', 'exporter.exporterProfile'])
                ->where('user_id', $userId)
                ->findOrFail($productId)
        );
    }

    public function make(Product $product): array
    {
        $result = $product->classification_result ?? [];
        // Produk katalog lama menyimpan kode yang diketik eksportir tanpa klasifikasi.
        $typedCode = $result === [] ? str_replace('.', '', (string) $product->hs_code) : '';

        return [
            'product_id' => $product->id,
            'source' => [
                'module' => 'products',
                'backend_engine' => $product->backend_engine,
                'backend_dataset_hash' => $product->backend_dataset_hash,
            ],
            'product' => [
                'name' => $product->name,
                'description' => $product->description,
                'category' => $product->type?->category?->name,
                'technical_attributes' => $product->technical_answers,
                'hs_heading_candidate' => $result['heading_candidate'] ?? null,
                'hs_code_8' => $result['hs_code_8'] ?? null,
                'hs_code_8_candidate' => $result['hs_code_8_candidate'] ?? (strlen($typedCode) === 8 ? $typedCode : null),
                'hs_rule_id' => $result['backend_rule_id'] ?? ($result['catalog_rule_id'] ?? null),
                'hs_reference' => $result['reference'] ?? null,
                'hs_review_required' => $result['review_required'] ?? true,
                'hs_status' => $result['status'] ?? 'unclassified',
            ],
            'exporter' => $product->exporter->exporterProfile?->only([
                'business_name', 'business_address', 'identity_type', 'identity_number', 'contact_email', 'contact_phone',
            ]) ?? [],
            'packing_and_price' => [
                'quantity' => $product->quantity,
                'quantity_unit' => $product->unit,
                'unit_price' => $product->price === null ? null : (float) $product->price,
                'currency' => $product->currency,
                'net_weight_kg' => $product->net_weight_kg,
                'gross_weight_kg' => $product->gross_weight_kg,
                'packaging_type' => $product->packaging_type,
                'length_cm' => $product->length_cm,
                'width_cm' => $product->width_cm,
                'height_cm' => $product->height_cm,
            ],
        ];
    }
}
