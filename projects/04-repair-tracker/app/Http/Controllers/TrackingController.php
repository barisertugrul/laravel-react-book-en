<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The pages where customers follow their device's status without signing in. */
class TrackingController extends Controller
{
    public function lookup(): Response
    {
        return Inertia::render('tracking/lookup', ['business' => config('app.name')]);
    }

    /** Lookup by the service number on the receipt + the last 4 digits of the phone. */
    public function find(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'phone_last4' => ['required', 'digits:4'],
        ]);

        $ticket = Ticket::with('customer')->where('code', mb_strtoupper(trim($validated['code'])))->first();

        // A right number with a wrong phone gets the same message: saying which one is wrong
        // would let an attacker try service numbers one by one.
        if (! $ticket || ! str_ends_with(Customer::normalizePhone($ticket->customer->phone), $validated['phone_last4'])) {
            return back()->withErrors(['code' => 'No repair ticket matches these details.']);
        }

        return redirect($ticket->tracking_url);
    }

    /**
     * The events shown to the customer. An undone change and the event that undid it
     * are hidden together: for the customer, the change never happened (and no email went out).
     */
    private function publicEvents(Ticket $ticket)
    {
        $events = $ticket->events()->where('is_public', true)->get();
        $reverted = $events->pluck('reverts_event_id')->filter();

        return $events->reject(fn ($e) => $e->isRevert() || $reverted->contains($e->id))->values();
    }

    public function show(Ticket $ticket): Response
    {
        return Inertia::render('tracking/show', [
            'business' => config('app.name'),
            // Only the fields meant for the customer: no internal notes, no technician details
            'ticket' => [
                'code' => $ticket->code,
                'device' => trim("{$ticket->device_type} · {$ticket->brand} {$ticket->model}"),
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'estimated_cost' => $ticket->estimated_cost,
                'final_cost' => $ticket->final_cost,
                'created_at' => $ticket->created_at,
            ],
            'events' => $this->publicEvents($ticket)->map(fn ($e) => [
                'id' => $e->id,
                'label' => $e->to_status->label(),
                'status' => $e->to_status->value,
                'note' => $e->note,
                'created_at' => $e->created_at,
            ]),
        ]);
    }
}
