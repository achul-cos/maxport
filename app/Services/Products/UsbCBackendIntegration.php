<?php

namespace App\Services\Products;

use App\Models\ProductExportCase;
use App\Services\Compliance\BackendAiComplianceEngine;
use App\Services\Compliance\BackendAiDataset;
use App\Services\Compliance\TriggerEvaluator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UsbCBackendIntegration
{
    public function __construct(
        private readonly BackendAiComplianceEngine $backend,
        private readonly BackendAiDataset $dataset,
        private readonly TriggerEvaluator $triggers,
        private readonly ProductClassificationEngine $reviewedRules
    ) {
    }

    public function supports(ProductExportCase $case): bool
    {
        return $case->product?->slug === 'usb-c-cable';
    }

    public function questions(): array
    {
        $raw = $this->dataset->clarificationQuestions();

        $mapped = $this->backend->generateQuestionnaire(
            'wires-cables',
            'Insulated Wires/Cables',
            'USB-C Cable'
        )['questions'];

        $allowed = array_column(
            array_filter(
                $raw,
                fn ($q) => in_array(
                    $q['stage'] ?? '',
                    ['classification', 'compliance'],
                    true
                )
            ),
            'attribute'
        );

        $questions = array_values(
            array_filter(
                $mapped,
                fn ($q) => in_array(
                    $q['key'],
                    $allowed,
                    true
                )
            )
        );

        foreach ($questions as &$q) {
            if ($q['key'] === 'insulation_material') {
                $labels = [
                    'plastic' => 'Plastic (PVC/TPU, etc.)',
                    'rubber' => 'Rubber',
                    'paper' => 'Paper',
                    'other' => 'Other',
                    'unknown' => 'Unknown',
                ];

                $q['options'] = array_map(
                    fn ($option) => [
                        ...$option,
                        'label' => $labels[$option['value']]
                            ?? $option['label'],
                    ],
                    $q['options'] ?? []
                );
            }

            $q['required'] = true;
        }

        unset($q);

        return $questions;
    }

    public function applies(array $question, array $answers): bool
    {
        $key = $question['key'];

        if ($key === 'core_diameter_mm') {
            return (
                $answers['insulation_material'] ?? null
            ) === 'plastic';
        }

        if (
            $key === 'telecommunication_use'
            && ($answers['connector_present'] ?? null) !== 'yes'
        ) {
            return false;
        }

        if (
            $key === 'telecommunication_use'
            && !is_numeric($answers['voltage_rating_v'] ?? null)
        ) {
            return false;
        }

        $trigger = (string) ($question['trigger'] ?? '');

        if (
            $trigger !== ''
            && $this->triggers->isParseable($trigger)
        ) {
            return $this->triggers->evaluate(
                $trigger,
                $answers
            );
        }

        return true;
    }

    public function validatedAnswers(array $input): array
    {
        $questions = $this->questions();

        $allowed = array_column(
            $questions,
            'key'
        );

        $answers = array_intersect_key(
            $input,
            array_flip(
                array_merge(
                    $allowed,
                    ['telecommunication_use_detail']
                )
            )
        );

        $rules = [];

        foreach ($questions as $q) {
            if (!$this->applies($q, $answers)) {
                unset(
                    $answers[$q['key']],
                    $answers[$q['key'] . '_detail']
                );

                continue;
            }

            $name = $q['key'];
            $type = $q['type'];

            $rule = ['required'];

            if ($type === 'enum') {
                $rule[] = Rule::in(
                    array_column(
                        $q['options'] ?? [],
                        'value'
                    )
                );
            } elseif (
                in_array(
                    $type,
                    ['boolean', 'boolean_plus_text'],
                    true
                )
            ) {
                $rule[] = Rule::in([
                    'yes',
                    'no',
                ]);
            } elseif ($type === 'integer') {
                array_push(
                    $rule,
                    'integer',
                    'min:1',
                    'max:999999999'
                );
            } elseif ($type === 'number') {
                array_push(
                    $rule,
                    'numeric',
                    'gt:0',
                    'max:1000000'
                );
            } else {
                array_push(
                    $rule,
                    'string',
                    'max:1000'
                );
            }

            $rules[$name] = $rule;

            if ($type === 'boolean_plus_text') {
                $rules[$name . '_detail'] = [
                    ($answers[$name] ?? null) === 'yes'
                        ? 'required'
                        : 'nullable',
                    'string',
                    'max:1000',
                ];
            }
        }

        return Validator::make(
            $answers,
            $rules
        )->validate();
    }

    public function classify(ProductExportCase $case): array
    {
        if (!$this->supports($case)) {
            throw new \LogicException(
                'The USB-C backend only supports the usb-c-cable product.'
            );
        }

        $answers = $case->technical_answers ?? [];

        $suggestion = $this->backend
            ->candidateClassification($answers);

        $rules = $this->dataset->classificationRules();

        $sources = $this->dataset->sources();

        $hs = $suggestion['hs'] ?? null;

        $clean = is_string($hs)
            ? preg_replace('/[^0-9]/', '', $hs)
            : null;

        $matchingRule = collect($rules)->first(
            fn ($rule) =>
                isset($rule['result']['candidate_hs'])
                && preg_replace(
                    '/[^0-9]/',
                    '',
                    (string) $rule['result']['candidate_hs']
                ) === $clean
        );

        if (
            $clean !== null
            && (
                !preg_match('/^[0-9]{8}$/', $clean)
                || !$matchingRule
            )
        ) {
            $clean = null;
        }

        $reviewed = $this->reviewedRules->classify($case);

        $isReviewed = (
            $reviewed['status'] ?? null
        ) === 'candidate_found';

        $status = $isReviewed
            ? 'candidate_found'
            : (
                $clean
                    ? 'candidate_unverified'
                    : 'manual_review'
            );

        $sourceIds = $matchingRule['source_ids'] ?? [];

        $references = array_values(
            array_filter(
                $sources,
                fn ($source) => in_array(
                    $source['id'] ?? null,
                    $sourceIds,
                    true
                )
            )
        );

        $summary = (string) (
            $suggestion['summary']
            ?? 'A candidate HS classification was evaluated using the USB-C backend dataset.'
        );

        return [
            'status' => $status,

            'heading_candidate' =>
                $suggestion['heading']
                ?? $case->product->heading_hint,

            'subheading_candidate' =>
                $suggestion['subheading'] ?? null,

            'hs_code_8_candidate' => $clean,

            'hs_code_8' => $isReviewed
                ? $reviewed['hs_code_8']
                : null,

            'code_description' => $isReviewed
                ? $reviewed['code_description']
                : null,

            'backend_rule_id' =>
                $matchingRule['id'] ?? 'CLS008',

            'backend_dataset' =>
                'backend-ai/usb-c-cable-dataset',

            'reference' => $isReviewed
                ? $reviewed['reference']
                : null,

            'backend_sources' => array_map(
                fn ($r) => [
                    'id' => $r['id'] ?? null,
                    'authority' => $r['authority'] ?? null,
                    'url' => $r['url'] ?? null,
                ],
                $references
            ),

            'explanation' => $isReviewed
                ? $reviewed['explanation']
                : $summary
                    . ' The backend dataset is a prototype. The candidate HS code must be verified against the current official BTKI/AHTN classification and Singapore Customs requirements.',

            'next_steps' =>
                $this->backend->evaluate(
                    'wires-cables',
                    'Insulated Wires/Cables',
                    'USB-C Cable',
                    $this->questions(),
                    $answers
                )['issues'] ?? [],

            'review_required' => true,
        ];
    }
}
