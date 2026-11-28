<?php

namespace App\Actions;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Undoes the last status change.
 * History is never deleted: the undo is recorded as a new event (who undid what, and when).
 */
class UndoLastStatusChange
{
    public function handle(Ticket $ticket, User $by): Ticket
    {
        $event = $ticket->latestEvent();

        if (! $event || $event->from_status === null) {
            throw ValidationException::withMessages(['undo' => 'There is no status change to undo.']);
        }

        // Chained undos ("undo the undo") cause confusion, so we don't allow them.
        if ($event->isRevert()) {
            throw ValidationException::withMessages(['undo' => 'The last action is already an undo. Change the status the normal way.']);
        }

        DB::transaction(function () use ($ticket, $event, $by) {
            $ticket->update(['status' => $event->from_status]);

            $ticket->events()->create([
                'user_id' => $by->id,
                'from_status' => $event->to_status,
                'to_status' => $event->from_status,
                'note' => "Undone: {$event->to_status->label()} → {$event->from_status->label()}",
                // Undoing a change the customer never saw is hidden from the customer too
                'is_public' => $event->is_public,
                'reverts_event_id' => $event->id,
            ]);
        });

        return $ticket;
    }
}
