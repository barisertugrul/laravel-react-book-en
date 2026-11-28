<?php

namespace App\Enums;

enum CardTheme: string
{
    case Classic = 'classic';
    case Night = 'night';
    case Ocean = 'ocean';

    public function label(): string
    {
        return match ($this) {
            self::Classic => 'Classic',
            self::Night => 'Night',
            self::Ocean => 'Ocean',
        };
    }
}
