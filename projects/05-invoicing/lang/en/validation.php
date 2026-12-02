<?php

/*
| Overrides for Laravel's English validation messages (see Chapter 2).
| Only the field names that don't read well on their own change here.
*/

return [
    'attributes' => [
        'tax_number' => 'tax ID',
        'tax_office' => 'tax region',
        'contact_id' => 'contact',
        'lines' => 'invoice lines',
        'lines.*.description' => 'description',
        'lines.*.quantity' => 'quantity',
        'lines.*.unit_price' => 'unit price',
        'lines.*.discount_rate' => 'discount',
        'lines.*.vat_rate' => 'VAT rate',
        'paid_at' => 'payment date',
        'method' => 'payment method',
        'reason' => 'cancellation reason',
    ],
];
