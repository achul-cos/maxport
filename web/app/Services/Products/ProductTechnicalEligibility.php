<?php

namespace App\Services\Products;

use App\Models\ProductExportCase;
use App\Models\ProductCatalogItem;

class ProductTechnicalEligibility
{
    public function __construct(
        private readonly UsbCBackendIntegration $usbC,
        private readonly ProductClassificationEngine $catalog
    ) {
    }

    public function assess(ProductExportCase $exportCase): array
    {
        if ($exportCase->product?->slug === 'usb-c-cable') {
            return $this->usbC->classify($exportCase);
        }

        return $this->catalog->classify($exportCase);
    }

    public function canProceed(array $result): bool
    {
        $code = $result['hs_code_8_candidate']
            ?? $result['hs_code_8']
            ?? null;

        return is_string($code)
            && preg_match('/^[0-9]{8}$/D', $code) === 1
            && in_array(
                $result['status'] ?? null,
                ['candidate_found', 'candidate_unverified'],
                true
            )
            && !($result['ambiguous'] ?? false);
    }

    public function unsupportedChoices(
        ProductCatalogItem $product
    ): array {
        if ($product->slug === 'usb-c-cable') {
            return [];
        }

        $rules = $product->rules()
            ->where('is_active', true)
            ->get();

        $out = [];

        foreach ($product->questions ?? [] as $question) {
            if (($question['type'] ?? null) !== 'select') {
                continue;
            }

            $key = $question['key'] ?? null;

            if (!$key) {
                continue;
            }

            $allowed = [];
            $constrained = false;

            foreach ($rules as $rule) {
                $conditions = $rule->conditions ?? [];

                if (!array_key_exists($key, $conditions)) {
                    continue;
                }

                $constrained = true;

                $expected = $conditions[$key];

                $values = is_array($expected)
                    ? ($expected['in'] ?? [])
                    : [$expected];

                foreach ($values as $value) {
                    $allowed[] = (string) $value;
                }
            }

            if ($constrained) {
                $options = array_map(
                    'strval',
                    array_keys($question['options'] ?? [])
                );

                $out[$key] = array_values(
                    array_diff(
                        $options,
                        array_unique($allowed)
                    )
                );
            }
        }

        return $out;
    }

    public function feedback(array $result): array
    {
        $status = $result['status'] ?? 'manual_review';

        $titles = [
            'needs_information' =>
                'Additional technical information is required to determine the HS code.',

            'ambiguous' =>
                'Multiple HS code candidates have been identified.',

            'unsupported_variant' =>
                'This product variant is not yet covered by the available classification rules.',

            'manual_review' =>
                'An 8-digit HS code candidate could not be determined automatically.',
        ];

        $fields = array_values(
            array_filter(
                array_merge(
                    $result['missing_questions'] ?? [],
                    $result['fields_to_review'] ?? []
                ),
                'is_string'
            )
        );

        return [
            'title' => $titles[$status]
                ?? 'Additional classification review is required.',

            'message' => (string) (
                $result['explanation']
                ?? 'Please review the product specifications.'
            ),

            'fields' => array_slice(
                array_unique($fields),
                0,
                10
            ),

            'hint' =>
                'If this product variant is not supported, the classification rules may require further review.',
        ];
    }
}
