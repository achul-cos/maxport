<?php

namespace App\Services\Documents;

use App\Models\ExportDocument;
use DateTimeImmutable;

/**
 * Checks the fields OCR read from a Commercial Invoice: are they complete, plausible,
 * and the same as the invoice prepared in MAXPORT? Uses fixed rules only.
 *
 * Statuses: "failed" = must be corrected, "review" = a person has to decide, "passed" = fine.
 */
class InvoiceReviewer
{
    private const NUMBERS = ['quantity', 'unit_price', 'discount', 'additional_charges', 'freight', 'insurance'];

    /** Zero means "not used" for these amounts. */
    private const CHARGES = ['discount', 'additional_charges', 'freight', 'insurance'];

    /** Values that cannot be right when they contain no letter at all. */
    private const NAMES = [
        'exporter_name', 'exporter_address', 'buyer_name', 'buyer_address', 'consignee_name',
        'consignee_address', 'product_name', 'product_description', 'country_of_origin', 'unit',
        'named_place', 'port_of_loading', 'port_of_destination',
    ];

    private const MONTHS = [
        'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'mei' => 'May',
        'juni' => 'June', 'juli' => 'July', 'agustus' => 'August', 'oktober' => 'October',
        'desember' => 'December',
    ];

    private const FIX = 'Correct this in the document, then upload it again.';

    private const DECIDE = 'If the document is right, update the invoice in MAXPORT. Otherwise correct the document and upload it again.';

    private const LOOK = 'Compare this value with the original document.';

    public function __construct(
        private readonly DocumentGenerator $generator,
        private readonly DocumentPrefiller $prefiller,
    ) {
    }

    /**
     * @param  array<string,mixed>  $ocr  "fields" from the OCR service
     * @param  bool  $exactText  true for DOCX. Images and PDFs are recognised by OCR, so a missing
     *                           value there may be a reading problem instead of an empty field.
     * @return array<int, array{key:string,label:string,status:string,found:string,expected:?string,reason:string,action:string}>
     *         sorted: failed, review, passed
     */
    public function review(array $ocr, ?ExportDocument $document, bool $exactText): array
    {
        $type = DocumentDefinitions::COMMERCIAL_INVOICE;
        $found = $this->foundValues($ocr);
        $expected = $document?->data;
        $hsUnverified = $document === null || $this->prefiller->hsIsUnverified($document->source_snapshot ?? []);
        $checks = [];

        foreach (DocumentDefinitions::fields($type) as $key => $field) {
            $value = $this->clean($key, $found[$key] ?? null);
            $reference = $this->clean($key, $expected[$key] ?? null);
            $required = $field['required']
                || ($key === 'consignee_address' && $this->clean('consignee_name', $found['consignee_name'] ?? null) !== null);

            $check = [
                'key' => $key,
                'label' => $field['label'],
                'found' => $this->display($key, $value),
                'expected' => $reference === null ? null : $this->display($key, $reference),
            ];

            if ($value === null) {
                if ($required) {
                    $checks[] = $check + $this->missing($exactText);
                } elseif ($reference !== null) {
                    $checks[] = $check + $this->result('review', 'This is filled in MAXPORT but was not found in the document.', self::DECIDE);
                } elseif ($key === 'hs_code') {
                    $checks[] = $check + $this->result('review', 'No HS Code was found in the document.', 'Add the HS Code once it is confirmed.');
                }

                continue;
            }

            $checks[] = $check + (
                $this->implausible($key, $value)
                ?? $this->different($key, $value, $reference, $document !== null)
                ?? ($key === 'hs_code' && $hsUnverified
                    ? $this->result('review', 'This HS Code is still a candidate and has not been verified.', 'Confirm the code with an official source before export.')
                    : $this->result('passed', $reference === null ? 'Filled in and plausible.' : 'Matches the invoice in MAXPORT.', ''))
            );
        }

        if ($this->clean('exporter_nib', $found['exporter_nib']) === null
            && $this->clean('exporter_npwp', $found['exporter_npwp']) === null) {
            // Replaces the separate NIB / NPWP rows: one of the two is enough.
            $checks = array_filter($checks, fn (array $c) => ! in_array($c['key'], ['exporter_nib', 'exporter_npwp'], true));
            $checks[] = [
                'key' => 'exporter_identity', 'label' => 'NIB or NPWP', 'found' => 'Not found',
                'expected' => $expected ? (($expected['exporter_nib'] ?? null) ?: ($expected['exporter_npwp'] ?? null)) : null,
            ] + $this->missing($exactText);
        }

        $checks = [...array_values($checks), ...$this->amounts($ocr, $expected, $exactText)];

        $order = ['failed' => 0, 'review' => 1, 'passed' => 2];
        usort($checks, fn (array $a, array $b) => $order[$a['status']] <=> $order[$b['status']]);

        return $checks;
    }

    /** @return array<string,mixed> OCR output under the field names of the MAXPORT invoice form */
    private function foundValues(array $ocr): array
    {
        $item = $this->items($ocr)[0] ?? [];
        $party = fn (string $role, string $key) => is_array($ocr[$role] ?? null)
            ? ($ocr[$role][$key] ?? null)
            : ($key === 'name' ? ($ocr[$role] ?? null) : null);
        $goods = fn (string $key) => $ocr[$key] ?? ($item[$key] ?? null);

        $values = [
            'invoice_date' => $ocr['invoice_date'] ?? ($ocr['date'] ?? null),
            'product_description' => $ocr['product_description'] ?? ($item['description'] ?? null),
            'product_name' => $ocr['product_name'] ?? ($item['name'] ?? ($item['description'] ?? ($ocr['product_description'] ?? null))),
            'hs_code' => $goods('hs_code') ?? ($ocr['hs_codes'][0] ?? null),
            'country_of_origin' => $goods('country_of_origin'),
            'quantity' => $goods('quantity'),
            'unit' => $goods('unit'),
            'unit_price' => $goods('unit_price'),
        ];
        foreach (['name', 'address', 'email', 'phone', 'nib', 'npwp'] as $key) {
            $values["exporter_{$key}"] = $party('seller', $key);
        }
        foreach (['name', 'address'] as $key) {
            $values["buyer_{$key}"] = $party('buyer', $key);
            $values["consignee_{$key}"] = $party('consignee', $key);
        }
        // "Same as buyer" arrives as a copy of the buyer; the form leaves it empty.
        if ($values['consignee_name'] === $values['buyer_name'] && $values['consignee_address'] === $values['buyer_address']) {
            $values['consignee_name'] = $values['consignee_address'] = null;
        }

        return $values + $ocr;
    }

    /** @return array<int, array<string,mixed>> */
    private function items(array $ocr): array
    {
        return array_values(array_filter(is_array($ocr['line_items'] ?? null) ? $ocr['line_items'] : [], 'is_array'));
    }

    /** One comparable form per field; null when empty. */
    private function clean(string $key, mixed $value): string|float|null
    {
        if (! is_scalar($value) || trim((string) $value) === '' || trim((string) $value) === '-') {
            return null;
        }
        if (in_array($key, self::NUMBERS, true)) {
            if (! is_numeric($value)) {
                return trim((string) $value);
            }
            $number = round((float) $value, $key === 'quantity' ? 3 : 2);

            return $number == 0 && in_array($key, self::CHARGES, true) ? null : $number;
        }

        $text = trim((string) $value);

        return match ($key) {
            'invoice_date' => $this->date($text) ?? $text,
            'currency' => in_array(mb_strtoupper($text), ['RP', 'RUPIAH'], true) ? 'IDR' : mb_strtoupper($text),
            'unit', 'incoterms' => mb_strtoupper($text),
            'hs_code' => preg_replace('/[.\s]/', '', $text),
            'payment_method' => DocumentDefinitions::PAYMENT_METHODS[$text] ?? $text,
            default => $text,
        };
    }

    private function date(string $text): ?string
    {
        $text = preg_replace_callback('/[a-z]+/i', fn ($m) => self::MONTHS[strtolower($m[0])] ?? $m[0], $text);
        foreach (['Y-m-d', 'd F Y', 'd M Y', 'd/m/Y', 'd.m.Y', 'F d, Y', 'M d, Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $text);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date && (! $errors || $errors['warning_count'] + $errors['error_count'] === 0)) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function display(string $key, string|float|null $value): string
    {
        if ($value === null) {
            return 'Not found';
        }

        return is_float($value) ? $this->number($value) : $value;
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ','), '0'), '.');
    }

    /** @return array{status:string,reason:string,action:string} */
    private function result(string $status, string $reason, string $action): array
    {
        return compact('status', 'reason', 'action');
    }

    private function missing(bool $exactText): array
    {
        return $exactText
            ? $this->result('failed', 'This is required but is empty in the document.', self::FIX)
            : $this->result('review', 'This is required but could not be read from the file.', 'Check that it is filled in and readable. A DOCX file is read more accurately.');
    }

    /** The value cannot be right, whatever MAXPORT has on record. */
    private function implausible(string $key, string|float $value): ?array
    {
        $fail = fn (string $reason) => $this->result('failed', $reason, self::FIX);

        if (in_array($key, self::NUMBERS, true)) {
            return match (true) {
                ! is_float($value) => $fail('This is not a number.'),
                $value < 0 || ($key === 'quantity' && $value == 0) => $fail('This must be greater than zero.'),
                default => null,
            };
        }
        if (in_array($key, self::NAMES, true) && ! preg_match('/\p{L}/u', $value)) {
            return $fail('This contains only numbers or symbols, so it does not look like a valid value.');
        }

        return match (true) {
            $key === 'invoice_date' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) => $fail('This is not a recognised date.'),
            $key === 'hs_code' && ! preg_match('/^\d{8}$/', $value) => $fail('The HS Code must have exactly 8 digits.'),
            $key === 'incoterms' && ! isset(DocumentDefinitions::INCOTERMS[$value]) => $fail('This is not an official Incoterms code, such as FOB or CIF.'),
            $key === 'exporter_email' && ! filter_var($value, FILTER_VALIDATE_EMAIL) => $fail('This is not a valid email address.'),
            default => null,
        };
    }

    private function different(string $key, string|float $value, string|float|null $reference, bool $linked): ?array
    {
        if ($reference !== null) {
            return $this->same($value, $reference)
                ? null
                : $this->result('review', 'The document and MAXPORT have different values.', self::DECIDE);
        }
        if ($linked) {
            return $this->result('review', 'This is in the document but is empty in MAXPORT.', self::DECIDE);
        }

        $options = match ($key) {
            'currency' => DocumentDefinitions::CURRENCIES,
            'unit' => DocumentDefinitions::UNITS,
            'payment_method' => array_flip(DocumentDefinitions::PAYMENT_METHODS),
            default => null,
        };

        return $options !== null && ! isset($options[$value])
            ? $this->result('review', 'This is not one of the options used in MAXPORT.', self::LOOK)
            : null;
    }

    /** Ignores case, spacing and punctuation, so "PT. Maju" equals "PT Maju". */
    private function same(string|float $a, string|float $b): bool
    {
        if (is_float($a) && is_float($b)) {
            return abs($a - $b) < 0.0005;
        }
        $plain = fn ($v) => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $v));

        return $plain($a) === $plain($b);
    }

    /** Recalculates the printed amounts. */
    private function amounts(array $ocr, ?array $expected, bool $exactText): array
    {
        $amount = fn (array $from, string $key): ?float => is_numeric($from[$key] ?? null) ? (float) $from[$key] : null;
        $row = fn (string $key, string $label, ?float $found, ?float $wanted, array $result) => [
            'key' => $key, 'label' => $label,
            'found' => $found === null ? 'Not found' : $this->number($found),
            'expected' => $wanted === null ? null : $this->number($wanted),
        ] + $result;
        $wrong = fn (string $how) => $this->result('failed', "The calculation does not add up: {$how}.", self::FIX);
        $passed = $this->result('passed', 'The calculation is correct.', '');
        $checks = [];
        $sum = 0.0;
        $items = $this->items($ocr);

        foreach ($items as $index => $item) {
            [$quantity, $price, $total] = [$amount($item, 'quantity'), $amount($item, 'unit_price'), $amount($item, 'total')];
            $sum = $sum === null || $total === null ? null : $sum + $total;
            $label = count($items) > 1 ? 'Amount of item '.($index + 1) : 'Amount of goods';

            if ($total === null) {
                $checks[] = $row("item_total_{$index}", $label, null, null, $this->missing($exactText));
            } elseif ($quantity !== null && $price !== null) {
                // The printed unit price is rounded to 2 decimals.
                $ok = abs($quantity * $price - $total) <= $quantity * 0.005 + 0.01;
                $checks[] = $row("item_total_{$index}", $label, $total, $ok ? null : round($quantity * $price, 2),
                    $ok ? $passed : $wrong('quantity × unit price'));
            }
        }

        $subtotal = $amount($ocr, 'subtotal');
        if ($subtotal !== null && $items !== [] && $sum !== null) {
            $ok = abs($subtotal - $sum) <= 0.01;
            $checks[] = $row('subtotal', 'Subtotal', $subtotal, $ok ? null : $sum, $ok ? $passed : $wrong('the sum of all item amounts'));
        }

        $grand = $amount($ocr, 'grand_total') ?? $amount($ocr, 'total_amount_after_tax');
        $reference = $expected === null ? null : $this->generator->totals($expected)['grand_total'];
        $calculated = $subtotal === null ? null : round(
            $subtotal - ($amount($ocr, 'discount') ?? 0) + ($amount($ocr, 'additional_charges') ?? 0)
            + ($amount($ocr, 'freight') ?? 0) + ($amount($ocr, 'insurance') ?? 0), 2);

        $checks[] = match (true) {
            $grand === null => $row('grand_total', 'Grand Total', null, $reference, $this->missing($exactText)),
            $calculated !== null && abs($grand - $calculated) > 0.01 => $row('grand_total', 'Grand Total', $grand, $calculated, $wrong('subtotal − discount + other charges')),
            $reference !== null && abs($grand - $reference) > 0.01 => $row('grand_total', 'Grand Total', $grand, $reference,
                $this->result('review', 'The document and MAXPORT have different values.', self::DECIDE)),
            $calculated === null && $reference === null => $row('grand_total', 'Grand Total', $grand, null,
                $this->result('review', 'The total was read, but there was no subtotal to check it against.', self::LOOK)),
            default => $row('grand_total', 'Grand Total', $grand, $reference, $passed),
        };

        return $checks;
    }
}
