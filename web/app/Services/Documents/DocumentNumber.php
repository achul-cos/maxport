<?php

namespace App\Services\Documents;

/**
 * Reads numbers typed by people, who use different conventions
 * (Indonesian "1.000,50" vs English "1,000.50").
 *
 * The one case that cannot be read safely is a single "." or "," followed by exactly
 * three digits ("1.000", "25,000"): it could mean one thousand or one. Instead of
 * guessing (and silently producing a wrong quantity or price), it is rejected with a
 * clear message asking the user to type the number without thousand separators.
 */
class DocumentNumber
{
    /**
     * @return array{0: ?string, 1: ?string} [normalised "1234.5" or null, error message or null]
     */
    public static function normalize(string $raw): array
    {
        $v = str_replace([' ', "\u{00A0}"], '', trim($raw));

        if ($v === '') {
            return [null, null];
        }

        if (! preg_match('/^[0-9][0-9.,]*$/', $v)) {
            return [null, 'Use digits only, for example 1000 or 12.5.'];
        }

        $dots = substr_count($v, '.');
        $commas = substr_count($v, ',');

        if ($dots === 0 && $commas === 0) {
            return [$v, null];
        }

        // Both separators: the last one is the decimal mark, the other groups thousands.
        if ($dots > 0 && $commas > 0) {
            if (preg_match('/^\d{1,3}(?:\.\d{3})+,\d+$/', $v)) {          // 1.000,50
                return [str_replace(',', '.', str_replace('.', '', $v)), null];
            }
            if (preg_match('/^\d{1,3}(?:,\d{3})+\.\d+$/', $v)) {          // 1,000.50
                return [str_replace(',', '', $v), null];
            }

            return [null, 'Invalid number format. Use digits only, for example 1000 or 12.5.'];
        }

        $sep = $dots > 0 ? '.' : ',';
        $count = max($dots, $commas);

        // Several identical separators: must be thousand groups (1.000.000 or 1,000,000).
        if ($count >= 2) {
            if (! preg_match('/^\d{1,3}(?:'.preg_quote($sep, '/').'\d{3})+$/', $v)) {
                return [null, 'Invalid number format. Use digits only, for example 1000 or 12.5.'];
            }

            return [str_replace($sep, '', $v), null];
        }

        // Exactly one separator.
        [$int, $frac] = explode($sep, $v, 2);

        if ($frac === '') {
            return [null, 'Invalid number format. Use digits only, for example 1000 or 12.5.'];
        }

        if (strlen($frac) === 3 && $int !== '0' && strlen($int) <= 3) {
            return [null, "\"{$raw}\" is ambiguous (thousands or decimals?). Type 1000 for one thousand, or 1.5 / 1,5 for a decimal."];
        }

        return [$int.'.'.$frac, null];
    }
}
