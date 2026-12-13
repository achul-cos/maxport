<?php

namespace App\Services\Compliance;

use App\Contracts\ComplianceEngine;
use App\Exceptions\ScreeningNotAvailableException;
use App\Services\Products\ProductRuleConditionMatcher;
use Override;

/** Identifies candidate HS codes for USB-C using seeded reference rules. */
class RuleBasedComplianceEngine implements ComplianceEngine
{
    private const string SUPPORTED_CATEGORY = 'wires-cables';

    private const string SUPPORTED_MATERIAL = 'USB-C Cable';

    public function __construct(
        private readonly UsbCHsDataset $dataset,
        private readonly TriggerEvaluator $trigger,
        private readonly ProductRuleConditionMatcher $matcher,
    ) {}

    public function isAvailable(string $categoryKey, string $material): bool
    {
        return $categoryKey === self::SUPPORTED_CATEGORY && $material === self::SUPPORTED_MATERIAL;
    }

    #[Override]
    public function generateQuestionnaire(string $categoryKey, string $categoryName, string $material): array
    {
        $this->ensureAvailable($categoryKey, $material);

        $questions = collect($this->dataset->clarificationQuestions())
            ->sortBy('priority')
            ->map(fn (array $q) => $this->mapQuestion($q))
            ->values()
            ->all();

        return ['questions' => $questions];
    }

    #[Override]
    public function evaluate(string $categoryKey, string $categoryName, string $material, array $questions, array $answers): array
    {
        $this->ensureAvailable($categoryKey, $material);

        $classification = $this->classify($answers);
        $nextSteps = $this->nextSteps($answers, $classification);

        return [
            // Kept as 'pass'/'fail' so the rest of the app (dashboard stats,
            // history badges) doesn't need its own vocabulary — but see
            // ExportSession::passed()'s doc comment: it means "a candidate
            // HS code was found", not "your product is compliant".
            'verdict' => $classification['status'] === 'candidate' ? 'pass' : 'fail',
            'summary' => $classification['summary'],
            'issues' => $nextSteps,
        ];
    }

    /**
     * Structured candidate result for the Product UI. Uses the SAME rule branch
     * as evaluate() and the USB-C questionnaire; nothing is guessed by the UI.
     * HS suggestions from this method are NOT customs rulings or verified codes.
     *
     * @return array{status:string,heading:?string,subheading:?string,hs:?string,summary:string}
     */
    public function candidateClassification(array $answers): array
    {
        return $this->classify($answers);
    }

    private function ensureAvailable(string $categoryKey, string $material): void
    {
        if (! $this->isAvailable($categoryKey, $material)) {
            throw new ScreeningNotAvailableException(
                "Screening isn't available yet for {$material} ({$categoryKey}). ".
                'The seeded rules for this engine currently cover USB-C cable.',
            );
        }
    }

    private function mapQuestion(array $q): array
    {
        $mapped = [
            'key' => $q['attribute'],
            'label' => $q['question'],
            'type' => $q['answer_type'],
            'trigger' => $q['trigger'] ?? null,
            'reason' => $q['reason'] ?? null,
        ];

        if (isset($q['unit'])) {
            $mapped['unit'] = $q['unit'];
        }

        if (isset($q['options'])) {
            // The dataset only stores raw values ("plastic", "unknown", …) —
            // title-case is enough because the seeded question text is
            // English too; no separate translation table to keep in sync.
            $mapped['options'] = collect($q['options'])
                ->map(fn (string $value) => ['value' => $value, 'label' => ucfirst($value)])
                ->all();
        }

        if (! empty($q['source_ids'])) {
            $mapped['source'] = collect($q['source_ids'])
                ->map(fn (string $id) => $this->dataset->source($id)['authority'] ?? $id)
                ->unique()
                ->implode(', ');
        }

        return $mapped;
    }

    /** @return array{status: 'candidate'|'needs_review', heading: ?string, subheading: ?string, hs: ?string, summary: string} */
    private function classify(array $answers): array
    {
        $attributes = [
            'connector_present' => $this->asBool($answers['connector_present'] ?? null),
            'voltage_rating_v' => $this->asFloat($answers['voltage_rating_v'] ?? null),
            'insulation_material' => is_string($answers['insulation_material'] ?? null)
                ? strtolower($answers['insulation_material'])
                : null,
            'core_diameter_mm' => $this->asFloat($answers['core_diameter_mm'] ?? null),
        ];
        $rules = collect($this->dataset->classificationRules())->keyBy('id');
        $subheadingRule = $rules->get('CLS002');

        if (! $this->matches($subheadingRule['conditions'] ?? [], $attributes)) {
            return [
                'status' => 'needs_review',
                'heading' => null,
                'subheading' => null,
                'hs' => null,
                'summary' => 'The product specifications do not yet match the USB-C rule for a connector and its voltage limit. Manual review is required.',
            ];
        }

        $heading = $rules->get('CLS001')['result']['candidate_heading'];
        $subheading = $subheadingRule['result']['candidate_subheading'];
        $candidate = $rules->first(fn (array $rule) => isset($rule['result']['candidate_hs'])
            && $this->matches($rule['conditions'] ?? [], $attributes));
        $hs = $candidate['result']['candidate_hs'] ?? null;

        $summary = $hs
            ? "Candidate classification: {$hs} — this is a candidate only, not an official HS ruling."
            : "Candidate classification: {$subheading} — the 8-digit code needs the insulation material and core diameter to narrow further.";

        return [
            'status' => 'candidate',
            'heading' => $heading,
            'subheading' => $subheading,
            'hs' => $hs,
            'summary' => $summary,
        ];
    }

    private function matches(array $conditions, array $attributes): bool
    {
        if ($conditions === []) {
            return false;
        }

        $result = $this->matcher->inspect($conditions, $attributes);

        return $result['missing'] === [] && $result['mismatched'] === [];
    }

    /** @return array<int, array{title: string, detail: string}> */
    private function nextSteps(array $answers, array $classification): array
    {
        $steps = [];

        $intendedUse = strtolower((string) ($answers['intended_use'] ?? ''));
        $mentionsAtm = str_contains($intendedUse, 'atm') || str_contains($intendedUse, 'automated teller');

        if ($mentionsAtm) {
            $steps[] = [
                'title' => 'Possible restricted-goods match (LRT001)',
                'detail' => 'Your stated use mentions ATM machines. Indonesia\'s export-restriction list has a specific '.
                    'entry (ex 8544.42.99) for power cables with connectors for ATM machines — compare your product '.
                    'against that exact scope before exporting.',
            ];
        } else {
            $steps[] = [
                'title' => 'Confirm export restriction status (LRT002)',
                'detail' => 'Run a current official Indonesian export-restriction (Lartas) lookup using the candidate '.
                    'HS code above — restriction lists change and this prototype doesn\'t check them live.',
            ];
        }

        if (($answers['telecommunication_use'] ?? null) !== null && $this->asBool($answers['telecommunication_use']) === true) {
            $steps[] = [
                'title' => 'Check telecommunications-specific subheadings (CLS003)',
                'detail' => 'You indicated this cable is used for telecommunications. Some 8544.42 subheadings '.
                    'distinguish telecommunications use specifically — verify the candidate code against those.',
            ];
        }

        $steps[] = [
            'title' => 'Confirm Singapore\'s HS/AHTN code',
            'detail' => 'Determine Singapore\'s 8-digit HS/AHTN code for this product using Singapore Customs\' HS '.
                'classification guidance, then run it through the HS/CA Product Code Checker.',
        ];

        if ($classification['status'] === 'candidate') {
            $steps[] = [
                'title' => 'Identify a Competent Authority if controlled',
                'detail' => 'If the HS/CA checker flags this as controlled, identify the relevant Competent Authority '.
                    'and the authorisation it requires before shipping.',
            ];
        } else {
            $steps[] = [
                'title' => 'Consider an official classification ruling',
                'detail' => 'Since classification remains uncertain from the answers given, Singapore Customs\' '.
                    'classification ruling service can provide a definitive answer.',
            ];
        }

        return $steps;
    }

    private function asBool(mixed $value): ?bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    private function asFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
