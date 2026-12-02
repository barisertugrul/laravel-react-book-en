<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * The one rule of money: amounts are stored as INTEGERS in CENTS.
 * $149.90 → 14990. Floating-point numbers are never used for money
 * (see the "Security review" at the end of the chapter).
 */
final class Money
{
    /** "149.90", "1250", "1,250.50" → 14990, 125000, 125050 */
    public static function parse(string|int|float $value): int
    {
        if (is_int($value)) {
            return $value * 100;
        }

        $value = trim((string) $value);

        // Commas are thousands separators, but only in the right places: "1,250.50" is fine,
        // "149,90" (a decimal comma from another locale) is rejected rather than read as 14990.
        if (str_contains($value, ',')) {
            if (! preg_match('/^-?\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $value)) {
                throw new InvalidArgumentException("Invalid amount: {$value}");
            }
            $value = str_replace(',', '', $value);
        }

        if (! preg_match('/^-?\d+(\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException("Invalid amount: {$value}");
        }

        // We split the text at the decimal point; it never becomes a float.
        [$dollars, $cents] = array_pad(explode('.', ltrim($value, '-')), 2, '0');
        $cents = (int) $dollars * 100 + (int) str_pad($cents, 2, '0');

        return str_starts_with($value, '-') ? -$cents : $cents;
    }

    /** 125050 → "$1,250.50" */
    public static function format(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.'$'.number_format(intdiv($cents, 100)).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Percentages with integer arithmetic; half cents are rounded up.
     * Rates (20% VAT, 5% discount) are integers.
     *   percentOf(14990, 20) → 2998    (14990 × 20 / 100)
     *   percentOf(333, 18)   → 60      (59.94 → 60)
     */
    public static function percentOf(int $cents, int $percent): int
    {
        return self::divideRounded($cents * $percent, 100);
    }

    /** Turns a quantity into an integer in thousandths: "2.5" → 2500, "1" → 1000 */
    public static function parseQuantity(string|int $value): int
    {
        $value = trim((string) $value);
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '0');

        return (int) $whole * 1000 + (int) str_pad(substr($fraction, 0, 3), 3, '0');
    }

    /** Unit price × quantity (quantity in thousandths) */
    public static function multiply(int $cents, int $quantityMilli): int
    {
        return self::divideRounded($cents * $quantityMilli, 1000);
    }

    /** Integer division; halves round away from zero (school rounding, not banker's rounding). */
    public static function divideRounded(int $dividend, int $divisor): int
    {
        $quotient = intdiv($dividend, $divisor);
        $remainder = $dividend % $divisor;

        if (abs($remainder) * 2 >= abs($divisor)) {
            $quotient += ($dividend < 0) !== ($divisor < 0) ? -1 : 1;
        }

        return $quotient;
    }
}
