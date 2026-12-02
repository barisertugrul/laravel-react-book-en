<?php

namespace App\Casts;

use App\Support\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A custom Eloquent cast.
 * The database stores cents (int), and the model reads cents (int).
 * When text such as "149.90" is assigned, it's converted to cents.
 */
class MoneyCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        return $value === null ? null : (int) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        return match (true) {
            $value === null || $value === '' => null,
            is_int($value) => $value,
            default => Money::parse((string) $value),
        };
    }
}
