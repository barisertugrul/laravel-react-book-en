<?php

namespace App\Support;

/**
 * Invoice line and total calculations. Everything is an integer in cents.
 *
 * For every line:
 *   gross     = unit price × quantity
 *   discount  = gross × discount rate
 *   net       = gross − discount
 *   VAT       = net × VAT rate
 *   total     = net + VAT
 *
 * Rounding happens PER LINE; invoice totals are the sum of the lines.
 * So every line is right on its own, and the lines always add up to the invoice total.
 */
final class InvoiceCalculator
{
    /**
     * @param  array{quantity: string|int, unit_price: int, discount_rate: int, vat_rate: int}  $line  unit_price in cents
     * @return array{gross: int, discount: int, net: int, vat: int, total: int}
     */
    public static function line(array $line): array
    {
        $gross = Money::multiply($line['unit_price'], Money::parseQuantity($line['quantity']));
        $discount = Money::percentOf($gross, (int) $line['discount_rate']);
        $net = $gross - $discount;
        $vat = Money::percentOf($net, (int) $line['vat_rate']);

        return [
            'gross' => $gross,
            'discount' => $discount,
            'net' => $net,
            'vat' => $vat,
            'total' => $net + $vat,
        ];
    }

    /**
     * @param  list<array>  $lines
     * @return array{subtotal: int, discount_total: int, vat_total: int, total: int, vat_breakdown: array<int, int>}
     */
    public static function totals(array $lines): array
    {
        $totals = ['subtotal' => 0, 'discount_total' => 0, 'vat_total' => 0, 'total' => 0, 'vat_breakdown' => []];

        foreach ($lines as $line) {
            $l = self::line($line);
            $totals['subtotal'] += $l['gross'];
            $totals['discount_total'] += $l['discount'];
            $totals['vat_total'] += $l['vat'];
            $totals['total'] += $l['total'];
            // Invoices show VAT separately for each rate (5%: ..., 20%: ...)
            $rate = (int) $line['vat_rate'];
            $totals['vat_breakdown'][$rate] = ($totals['vat_breakdown'][$rate] ?? 0) + $l['vat'];
        }

        ksort($totals['vat_breakdown']);

        return $totals;
    }
}
