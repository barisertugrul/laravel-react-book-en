<?php

namespace App\Enums;

/** The kind of contact: who we sell to, who we buy from. */
enum ContactType: string
{
    case Customer = 'customer';
    case Supplier = 'supplier';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Supplier => 'Supplier',
        };
    }
}
