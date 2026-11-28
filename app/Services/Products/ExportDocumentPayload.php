<?php
namespace App\Services\Products;

use App\Models\ProductExportCase;

class ExportDocumentPayload
{
    public function forUser(int $userId, string $caseId): array
    {
        $exportCase = ProductExportCase::with('product.category')
            ->where('user_id', $userId)
            ->findOrFail($caseId);

        return $this->make($exportCase);
    }

    public function make(ProductExportCase $exportCase): array
    {
        return [
            'product_case_id' => $exportCase->id,
            'source' => ['module'=>'product_identification', 'backend_engine'=>$exportCase->backend_engine, 'backend_dataset_hash'=>$exportCase->backend_dataset_hash],
            'product' => [
                'name' => $exportCase->product_name,
                'description' => $exportCase->product_description,
                'category' => $exportCase->product->category->name,
                'technical_attributes' => $exportCase->technical_answers,
                'hs_heading_candidate' => $exportCase->classification_result['heading_candidate'] ?? null,
                'hs_code_8' => $exportCase->classification_result['hs_code_8'] ?? null,
                'hs_code_8_candidate' => $exportCase->classification_result['hs_code_8_candidate'] ?? null, 
                'hs_rule_id' => $exportCase->classification_result['backend_rule_id'] ?? ($exportCase->classification_result['catalog_rule_id'] ?? null),
                'hs_reference' => $exportCase->classification_result['reference'] ?? null,
                'hs_review_required' => $exportCase->classification_result['review_required'] ?? true,
                'hs_status' => $exportCase->classification_result['status'] ?? 'unclassified',
            ],
            'exporter' => $exportCase->exporter_information,
            'shipment_and_transaction' => $exportCase->shipment_information,
        ];
    }
}
