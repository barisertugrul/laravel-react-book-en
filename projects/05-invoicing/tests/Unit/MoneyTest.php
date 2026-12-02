<?php

namespace Tests\Unit;

use App\Support\InvoiceCalculator;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function parseCases(): array
    {
        return [
            'whole number text' => ['1250', 125000],
            'decimal point' => ['149.90', 14990],
            'one decimal' => ['2.5', 250],
            'thousands separator' => ['1,250.50', 125050],
            'millions' => ['1,000,000', 100000000],
            'int dollars' => [12, 1200],
            'negative' => ['-10.05', -1005],
        ];
    }

    #[DataProvider('parseCases')]
    public function test_parse(string|int $input, int $expected): void
    {
        $this->assertSame($expected, Money::parse($input));
    }

    public function test_parse_rejects_garbage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::parse('12.345');
    }

    public function test_a_decimal_comma_is_rejected_not_misread(): void
    {
        // "149,90" from a European keyboard must not become $14,990
        $this->expectException(InvalidArgumentException::class);
        Money::parse('149,90');
    }

    public function test_format(): void
    {
        $this->assertSame('$1,250.50', Money::format(125050));
        $this->assertSame('$0.05', Money::format(5));
        $this->assertSame('-$1,000,000.00', Money::format(-100000000));
    }

    public function test_half_cents_round_away_from_zero(): void
    {
        $this->assertSame(3, Money::divideRounded(5, 2));   // 2.5 → 3
        $this->assertSame(2, Money::divideRounded(9, 4));   // 2.25 → 2
        $this->assertSame(-3, Money::divideRounded(-5, 2)); // -2.5 → -3
        $this->assertSame(60, Money::percentOf(333, 18));   // 59.94 → 60
    }

    public function test_quantity_is_parsed_in_thousandths(): void
    {
        $this->assertSame(2500, Money::parseQuantity('2.5'));
        $this->assertSame(1000, Money::parseQuantity('1'));
        $this->assertSame(125, Money::parseQuantity('0.125'));
    }

    public function test_line_calculation(): void
    {
        // 3 × 1,250.00 = 3,750.00; 10% discount = 375.00; net 3,375.00; 20% VAT = 675.00
        $this->assertSame(
            ['gross' => 375000, 'discount' => 37500, 'net' => 337500, 'vat' => 67500, 'total' => 405000],
            InvoiceCalculator::line(['quantity' => '3', 'unit_price' => 125000, 'discount_rate' => 10, 'vat_rate' => 20]),
        );
    }

    public function test_totals_are_the_sum_of_rounded_lines_and_vat_is_split_by_rate(): void
    {
        $totals = InvoiceCalculator::totals([
            ['quantity' => '1', 'unit_price' => 14990, 'discount_rate' => 0, 'vat_rate' => 20], // VAT 29.98
            ['quantity' => '3', 'unit_price' => 3333, 'discount_rate' => 0, 'vat_rate' => 5],   // 99.99; VAT 4.9995 → 5.00
        ]);

        $this->assertSame(24989, $totals['subtotal']);
        $this->assertSame([5 => 500, 20 => 2998], $totals['vat_breakdown']);
        $this->assertSame(3498, $totals['vat_total']);
        $this->assertSame(28487, $totals['total']);
    }
}
