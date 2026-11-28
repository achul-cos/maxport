<?php

namespace App\Services\Products;

use App\Models\ProductCatalogItem;
use App\Models\ProductCategory;
use App\Models\ProductHsRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AvailableProductCatalog
{
    private function hasUsbBackend(): bool
    {
        $base = base_path('backend-ai/usb-c-cable-dataset');

        foreach ([
            '02_clarification_questions.json',
            '03_classification_rules.json',
            '07_sources.json',
        ] as $filename) {
            if (!is_readable($base . '/' . $filename)) {
                return false;
            }

            if (!is_array(json_decode(
                (string) file_get_contents($base . '/' . $filename),
                true
            ))) {
                return false;
            }
        }

        $rules = json_decode(
            (string) file_get_contents($base . '/03_classification_rules.json'),
            true
        );

        $sources = json_decode(
            (string) file_get_contents($base . '/07_sources.json'),
            true
        );

        $sourceIds = collect($sources)
            ->filter(fn ($source) =>
                !empty($source['id'])
                && filter_var($source['url'] ?? null, FILTER_VALIDATE_URL)
            )
            ->pluck('id')
            ->all();

        return collect($rules)->contains(function ($rule) use ($sourceIds) {
            $code = preg_replace(
                '/[^0-9]/',
                '',
                (string) ($rule['result']['candidate_hs'] ?? '')
            );

            return preg_match('/^[0-9]{8}$/D', $code) === 1
                && count(array_intersect(
                    $rule['source_ids'] ?? [],
                    $sourceIds
                )) > 0;
        });
    }

    private function ruleIsReachable(
        ProductCatalogItem $product,
        ProductHsRule $rule
    ): bool {
        if (
            !$rule->is_active
            || !preg_match('/^[0-9]{8}$/D', (string) $rule->hs_code)
            || (
                $product->heading_hint
                && !str_starts_with(
                    $rule->hs_code,
                    $product->heading_hint
                )
            )
            || !filled($rule->source_title)
            || !filled($rule->reference_edition)
            || !filter_var($rule->source_url, FILTER_VALIDATE_URL)
        ) {
            return false;
        }

        $conditions = $rule->conditions ?? [];

        if (!$conditions) {
            return false;
        }

        $questions = collect($product->questions ?? [])
            ->keyBy('key');

        foreach ($conditions as $key => $expected) {
            $question = $questions->get($key);

            if (!$question) {
                return false;
            }

            if (($question['type'] ?? null) === 'select') {
                $options = array_map(
                    'strval',
                    array_keys($question['options'] ?? [])
                );

                $values = is_array($expected)
                    ? ($expected['in'] ?? [])
                    : [$expected];

                if (
                    !is_array($values)
                    || !array_intersect(
                        $options,
                        array_map('strval', $values)
                    )
                ) {
                    return false;
                }
            } elseif (($question['type'] ?? null) === 'number') {
                if (!is_array($expected)) {
                    return false;
                }

                $lower = (float) ($question['min'] ?? 0);
                $upper = (float) ($question['max'] ?? PHP_FLOAT_MAX);

                foreach ($expected as $operator => $limit) {
                    if (!is_numeric($limit)) {
                        return false;
                    }

                    if (in_array($operator, ['min', 'gt'], true)) {
                        $lower = max($lower, (float) $limit);
                    } elseif (in_array($operator, ['max', 'lt'], true)) {
                        $upper = min($upper, (float) $limit);
                    } else {
                        return false;
                    }
                }

                if ($lower > $upper) {
                    return false;
                }
            } else {
                return false;
            }
        }

        return true;
    }

    public function query(): Builder
    {
        $usbAvailable = $this->hasUsbBackend();

        $ids = ProductCatalogItem::query()
            ->where('is_active', true)
            ->with('rules')
            ->get()
            ->filter(fn (ProductCatalogItem $product) =>
                $product->slug === 'usb-c-cable'
                    ? $usbAvailable
                    : $product->rules->contains(
                        fn (ProductHsRule $rule) =>
                            $this->ruleIsReachable($product, $rule)
                    )
            )
            ->pluck('id')
            ->all();

        return ProductCatalogItem::query()
            ->where('is_active', true)
            ->whereIn('id', $ids);
    }

    public function categories(): Collection
    {
        $products = $this->query()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category_id');

        return ProductCategory::query()
            ->orderBy('sort_order')
            ->get()
            ->filter(
                fn (ProductCategory $category) =>
                    $products->has($category->id)
            )
            ->each(
                fn (ProductCategory $category) =>
                    $category->setRelation(
                        'products',
                        $products->get($category->id)
                    )
            )
            ->values();
    }
}
