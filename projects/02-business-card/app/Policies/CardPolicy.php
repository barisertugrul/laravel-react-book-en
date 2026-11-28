<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization rules for cards.
 * Laravel finds this class for the Card model automatically, by its name.
 */
class CardPolicy
{
    public function create(User $user): Response
    {
        return $user->hasReachedCardLimit()
            ? Response::deny(sprintf(
                'The %s plan includes up to %d card(s). Upgrade your plan to create more.',
                $user->plan->label(),
                $user->plan->cardLimit(),
            ))
            : Response::allow();
    }

    public function update(User $user, Card $card): bool
    {
        return $user->id === $card->user_id;
    }

    public function delete(User $user, Card $card): bool
    {
        return $user->id === $card->user_id;
    }
}
