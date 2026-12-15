<?php

namespace App\Services\Products;

use App\Models\ProductExportCase;
use App\Models\ProductHsRule;
use Illuminate\Support\Collection;

class ProductClassificationEngine
{
    public function __construct(
        private readonly ProductRuleConditionMatcher $matcher
    ) {}

    public function classify(ProductExportCase $exportCase): array
    {
        $product = $exportCase->product;

        $answers = $this->matcher->normalize(
            $exportCase->technical_answers ?? []
        );

        $base = [
            'heading_candidate' => $product->heading_hint,
            'hs_code_8' => null,
            'hs_code_8_candidate' => null,
            'code_description' => null,
            'reference' => null,
            'catalog_rule_id' => null,
            'review_required' => true,
            'status' => 'manual_review',
            'engine' => 'database_hs_rules',
            'explanation' =>
                'There is not enough information to determine an 8-digit HS code candidate.',
        ];

        $rules = $product->rules()
            ->where('is_active', true)
            ->get()
            ->filter(
                fn (ProductHsRule $rule) =>
                    $this->ruleIsUsable(
                        $rule,
                        $product->heading_hint
                    )
            );

        if ($rules->isEmpty()) {
            return array_replace($base, [
                'explanation' =>
                    'No active, source-backed 8-digit HS classification rules are available for this product.',
            ]);
        }

        $inspections = $rules->map(
            fn (ProductHsRule $rule) => [
                'rule' => $rule,
                'evidence' => $this->matcher->inspect(
                    $rule->conditions ?? [],
                    $answers
                ),
            ]
        );

        $possible = $inspections
            ->filter(
                fn (array $item) =>
                    $item['evidence']['mismatched'] === []
            )
            ->values();

        $complete = $possible
            ->filter(
                fn (array $item) =>
                    $item['evidence']['missing'] === []
            )
            ->values();

        if ($complete->isNotEmpty()) {
            $completeCodes = $complete
                ->pluck('rule.hs_code')
                ->unique()
                ->values();

            if ($completeCodes->count() > 1) {
                return array_replace($base, [
                    'status' => 'ambiguous',
                    'candidate_codes' => $completeCodes->all(),
                    'explanation' =>
                        'Multiple HS codes match the technical specifications. The classification rules require further review.',
                ]);
            }

            $code = $completeCodes->first();

            $competing = $possible->filter(
                fn (array $item) =>
                    $item['rule']->hs_code !== $code
                    && $item['evidence']['missing'] !== []
            );

            if ($competing->isNotEmpty()) {
                return $this->needsInformation(
                    $base,
                    $product->questions ?? [],
                    $competing,
                    [
                        'status' => 'needs_information',
                        'possible_codes_count' =>
                            $possible
                                ->pluck('rule.hs_code')
                                ->unique()
                                ->count(),
                    ]
                );
            }

            $winner = $complete->sort(
                function (array $a, array $b) {
                    $aReviewed =
                        filled($a['rule']->reviewed_by)
                        && $a['rule']->reviewed_at !== null;

                    $bReviewed =
                        filled($b['rule']->reviewed_by)
                        && $b['rule']->reviewed_at !== null;

                    return ($bReviewed <=> $aReviewed)
                        ?: (
                            count($b['rule']->conditions ?? [])
                            <=>
                            count($a['rule']->conditions ?? [])
                        );
                }
            )->first();

            $rule = $winner['rule'];

            $reviewed =
                filled($rule->reviewed_by)
                && $rule->reviewed_at !== null;

            $labels = $this->questionLabels(
                $product->questions ?? []
            );

            $used = array_keys(
                $rule->conditions ?? []
            );

            $ignored = array_values(
                array_diff(
                    array_keys($labels),
                    $used
                )
            );

            return array_replace($base, [
                'status' => $reviewed
                    ? 'candidate_found'
                    : 'candidate_unverified',

                'hs_code_8' => $reviewed
                    ? $rule->hs_code
                    : null,

                'hs_code_8_candidate' =>
                    $rule->hs_code,

                'code_description' =>
                    $rule->description,

                'catalog_rule_id' =>
                    'BTKI-' . str_pad(
                        (string) $rule->id,
                        5,
                        '0',
                        STR_PAD_LEFT
                    ),

                'reference' => [
                    'title' => $rule->source_title,
                    'url' => $rule->source_url,
                    'edition' => $rule->reference_edition,
                    'reviewed_at' =>
                        $rule->reviewed_at?->toDateString(),
                ],

                'decisive_attributes' => $used,

                'decisive_questions' => array_map(
                    fn ($key) => $labels[$key] ?? $key,
                    $used
                ),

                'non_decisive_attributes' =>
                    $ignored,

                'non_decisive_questions' => array_map(
                    fn ($key) => $labels[$key] ?? $key,
                    $ignored
                ),

                'matching_evidence' =>
                    $winner['evidence']['matched'],

                'explanation' =>
                    'The HS code candidate was identified automatically by matching the product specifications against active database rules, not test data. ' .
                    (
                        $reviewed
                            ? 'The rule has been reviewed internally, but this is not an official customs ruling.'
                            : 'The rule has not been reviewed internally. Its consistency with the latest BTKI requirements must be verified.'
                    ),
            ]);
        }

        if ($possible->isNotEmpty()) {
            return $this->needsInformation(
                $base,
                $product->questions ?? [],
                $possible
            );
        }

        $nearest = $inspections
            ->sortBy(
                fn (array $item) =>
                    count($item['evidence']['mismatched'])
            )
            ->first();

        $labels = $this->questionLabels(
            $product->questions ?? []
        );

        $review = array_keys(
            $nearest['evidence']['mismatched'] ?? []
        );

        return array_replace($base, [
            'status' => 'unsupported_variant',

            'fields_to_review' => array_map(
                fn ($key) => $labels[$key] ?? $key,
                $review
            ),

            'explanation' =>
                'The specifications do not match the available classification rules for this product. This does not mean the product has no HS code; additional classification references or rules are required.',
        ]);
    }

    private function needsInformation(
        array $base,
        array $questions,
        Collection $possible,
        array $extra = []
    ): array {
        $missing = $possible
            ->flatMap(
                fn (array $item) =>
                    $item['evidence']['missing']
            )
            ->unique()
            ->values()
            ->all();

        $labels = $this->questionLabels($questions);

        return array_replace(
            $base,
            [
                'status' => 'needs_information',

                'missing_attributes' => $missing,

                'missing_questions' => array_map(
                    fn ($key) => $labels[$key] ?? $key,
                    $missing
                ),

                'explanation' =>
                    'More than one HS code may apply, or essential distinguishing information is missing. Please complete the requested specifications; the system will not guess an HS code.',
            ],
            $extra
        );
    }

    private function questionLabels(array $questions): array
    {
        $labels = [];

        foreach ($questions as $question) {
            if (!empty($question['key'])) {
                $labels[$question['key']] =
                    $question['label'] ?? $question['key'];
            }
        }

        return $labels;
    }

    private function ruleIsUsable(
        ProductHsRule $rule,
        ?string $heading
    ): bool {
        return preg_match(
            '/^[0-9]{8}$/D',
            (string) $rule->hs_code
        ) === 1

            && (
                $heading === null
                || str_starts_with(
                    $rule->hs_code,
                    $heading
                )
            )

            && is_array($rule->conditions)

            && $rule->conditions !== []

            && filled($rule->source_title)

            && filled($rule->reference_edition)

            && filter_var(
                $rule->source_url,
                FILTER_VALIDATE_URL
            ) !== false;
    }
}
