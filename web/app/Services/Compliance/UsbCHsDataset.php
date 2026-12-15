<?php

namespace App\Services\Compliance;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class UsbCHsDataset
{
    public const string SLUG = 'usb-c-cable';

    private ?array $payload = null;

    public function available(): bool
    {
        $data = $this->load();
        if ($data === null) {
            return false;
        }

        $sourceIds = collect($data['sources'])
            ->filter(fn (array $source) => ! empty($source['id'])
                && filter_var($source['url'] ?? null, FILTER_VALIDATE_URL))
            ->pluck('id')
            ->all();

        return collect($data['classification_rules'])->contains(function (array $rule) use ($sourceIds): bool {
            $code = preg_replace('/[^0-9]/', '', (string) ($rule['result']['candidate_hs'] ?? ''));

            return preg_match('/^[0-9]{8}$/D', $code) === 1
                && array_intersect($rule['source_ids'] ?? [], $sourceIds) !== [];
        });
    }

    public function clarificationQuestions(): array
    {
        return $this->section('clarification_questions');
    }

    public function classificationRules(): array
    {
        return $this->section('classification_rules');
    }

    public function classificationHash(): string
    {
        return hash('sha256', json_encode($this->classificationRules(), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    public function lartasRules(): array
    {
        return $this->section('indonesia_lartas_rules');
    }

    public function singaporeImportRules(): array
    {
        return $this->section('singapore_import_rules');
    }

    public function sources(): array
    {
        return $this->section('sources');
    }

    public function source(string $id): ?array
    {
        return collect($this->sources())->firstWhere('id', $id);
    }

    private function section(string $section): array
    {
        return $this->load()[$section]
            ?? throw new RuntimeException('USB-C HS reference data is unavailable. Run HsIdentificationSeeder.');
    }

    private function load(): ?array
    {
        if ($this->payload !== null) {
            return $this->payload;
        }

        $json = DB::table('hs_reference_datasets')->where('slug', self::SLUG)->value('payload');

        return $json === null
            ? null
            : $this->payload = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
