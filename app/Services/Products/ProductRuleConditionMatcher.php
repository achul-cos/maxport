<?php

namespace App\Services\Products;

class ProductRuleConditionMatcher
{
    private const ALIASES = [
        'rechargeable' => [
            'yes' => [
                'yes',
                'y',
                'true',
                'rechargeable',
                'rechargeable battery',
                'ya',
                'isi ulang',
                'dapat diisi ulang',
            ],
            'no' => [
                'no',
                'n',
                'false',
                'non rechargeable',
                'non-rechargeable',
                'disposable',
                'single use',
                'tidak',
                'sekali pakai',
            ],
        ],

        'chemistry' => [
            'li_ion' => [
                'li_ion',
                'li ion',
                'li-ion',
                'lithium ion',
                'lithium-ion',
                'lithium ion battery',
            ],
            'li_polymer' => [
                'li_polymer',
                'li polymer',
                'lithium polymer',
                'lithium-polymer',
                'lipo',
            ],
        ],

        'configuration' => [
            'pack' => [
                'pack',
                'battery pack',
                'battery module',
                'paket baterai',
            ],
            'cell' => [
                'cell',
                'battery cell',
                'single cell',
                'sel',
                'sel baterai',
            ],
        ],

        'heating_source' => [
            'electric' => [
                'electric',
                'electricity',
                'electrical',
                'electric powered',
                'listrik',
            ],
        ],

        'primary_function' => [
            'heat_water' => [
                'heat_water',
                'heat water',
                'boil water',
                'water heating',
                'water boiling',
                'memanaskan air',
                'mendidihkan air',
            ],
        ],

        'built_in' => [
            'yes' => [
                'yes',
                'true',
                'built-in',
                'built in',
                'integrated',
                'ya',
                'tertanam',
            ],
            'no' => [
                'no',
                'false',
                'portable',
                'freestanding',
                'free standing',
                'not built in',
                'not built-in',
                'tidak',
                'tidak tertanam',
            ],
        ],

        'product_form' => [
            'kettle' => [
                'kettle',
                'electric kettle',
                'portable kettle',
                'water kettle',
                'ketel',
                'ketel listrik',
                'teko listrik',
            ],
        ],

        'power_source' => [
            'ac' => [
                'ac',
                'alternating current',
                'ac power',
                'arus bolak balik',
                'arus bolak-balik',
            ],
            'dc' => [
                'dc',
                'direct current',
                'dc power',
                'arus searah',
            ],
        ],

        'phase' => [
            'single' => [
                'single',
                'single phase',
                'single-phase',
                'one phase',
                '1 phase',
                '1 fase',
                'satu fase',
            ],
            'three' => [
                'three',
                'three phase',
                'three-phase',
                '3 phase',
                '3-phase',
                '3 fase',
                'tiga fase',
            ],
        ],
    ];

    public function normalize(array $answers): array
    {
        foreach ($answers as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            $value = trim($value);

            if (isset(self::ALIASES[$key])) {
                $folded = $this->fold($value);

                foreach (
                    self::ALIASES[$key] as $canonical => $synonyms
                ) {
                    if (
                        $folded === $this->fold($canonical)
                    ) {
                        $value = $canonical;
                        break;
                    }

                    foreach ($synonyms as $synonym) {
                        if (
                            $folded === $this->fold($synonym)
                        ) {
                            $value = $canonical;
                            break 2;
                        }
                    }
                }
            }

            $answers[$key] = $value;
        }

        return $answers;
    }

    private function fold(string $value): string
    {
        return strtolower(
            trim(
                preg_replace(
                    '/[\s_-]+/u',
                    ' ',
                    $value
                )
            )
        );
    }

    public function inspect(
        array $conditions,
        array $answers
    ): array {
        $missing = [];
        $mismatched = [];
        $matched = [];

        foreach ($conditions as $field => $expected) {
            $actual = $answers[$field] ?? null;

            if (
                $actual === null
                || $actual === ''
                || (
                    is_string($actual)
                    && strtolower(trim($actual)) === 'unknown'
                )
            ) {
                $missing[] = $field;
                continue;
            }

            if ($this->matches($actual, $expected)) {
                $matched[$field] = $actual;
            } else {
                $mismatched[$field] = $actual;
            }
        }

        return [
            'missing' => $missing,
            'mismatched' => $mismatched,
            'matched' => $matched,
        ];
    }

    public function matches(
        mixed $actual,
        mixed $condition
    ): bool {
        if (!is_array($condition)) {
            return is_scalar($actual)
                && (string) $actual === (string) $condition;
        }

        if ($condition === []) {
            return false;
        }

        foreach ($condition as $operator => $expected) {
            if (
                in_array(
                    $operator,
                    ['min', 'gt', 'max', 'lt'],
                    true
                )
                && !is_numeric($expected)
            ) {
                return false;
            }

            $number = is_scalar($actual)
                && is_numeric($actual)
                    ? (float) $actual
                    : null;

            $pass = match ($operator) {
                'min' =>
                    $number !== null
                    && $number >= (float) $expected,

                'gt' =>
                    $number !== null
                    && $number > (float) $expected,

                'max' =>
                    $number !== null
                    && $number <= (float) $expected,

                'lt' =>
                    $number !== null
                    && $number < (float) $expected,

                'in' =>
                    is_array($expected)
                    && is_scalar($actual)
                    && in_array(
                        (string) $actual,
                        array_map('strval', $expected),
                        true
                    ),

                'not_in' =>
                    is_array($expected)
                    && is_scalar($actual)
                    && !in_array(
                        (string) $actual,
                        array_map('strval', $expected),
                        true
                    ),

                default => false,
            };

            if (!$pass) {
                return false;
            }
        }
        return true;
    }
}
