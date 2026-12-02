<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Sales = 'sales';
    case Purchase = 'purchase';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Sales',
            self::Purchase => 'Purchase',
        };
    }

    /** Invoice number prefix: INV-2026-0001, BILL-2026-0001 */
    public function prefix(): string
    {
        return match ($this) {
            self::Sales => 'INV',
            self::Purchase => 'BILL',
        };
    }
}
