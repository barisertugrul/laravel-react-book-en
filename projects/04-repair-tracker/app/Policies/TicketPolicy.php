<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /** How long technicians can undo their own change (minutes) */
    public const UNDO_WINDOW_MINUTES = 15;

    /**
     * Runs before every other check.
     * Returning true allows the action; returning null falls through to the matching method.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->assigned_to === null || $ticket->assigned_to === $user->id;
    }

    /** To change the status, the ticket must be assigned to the technician. */
    public function update(User $user, Ticket $ticket): bool
    {
        return $ticket->assigned_to === $user->id;
    }

    /** A technician can take an unassigned ticket. */
    public function claim(User $user, Ticket $ticket): bool
    {
        return $ticket->assigned_to === null;
    }

    /**
     * Undoing the last status change. Admins always can (before());
     * technicians only their own last change, within a time limit.
     */
    public function undo(User $user, Ticket $ticket): bool
    {
        $event = $ticket->latestEvent();

        return $event !== null
            && $event->user_id === $user->id
            && $event->created_at->gt(now()->subMinutes(self::UNDO_WINDOW_MINUTES));
    }

    /** Assigning to someone else is an admin's job (before() already allows admins). */
    public function assign(User $user, Ticket $ticket): bool
    {
        return false;
    }
}
