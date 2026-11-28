<?php

namespace App\Enums;

/** The user's subscription plan and the limits that come with it. */
enum Plan: string
{
    case Free = 'free';
    case Pro = 'pro';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Pro => 'Pro',
        };
    }

    /** The maximum number of cards on this plan. */
    public function cardLimit(): int
    {
        return match ($this) {
            self::Free => 1,
            self::Pro => 5,
        };
    }

    /** @return list<CardTheme> */
    public function themes(): array
    {
        return match ($this) {
            self::Free => [CardTheme::Classic],
            self::Pro => CardTheme::cases(),
        };
    }

    /** Summary sent to the React side. */
    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
            'card_limit' => $this->cardLimit(),
            'themes' => array_map(fn (CardTheme $theme) => $theme->value, $this->themes()),
        ];
    }
}
