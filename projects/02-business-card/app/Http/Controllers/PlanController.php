<?php

namespace App\Http\Controllers;

use App\Enums\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The plan switching screen. We don't take payments in this chapter; payments
 * come in Chapter 6 (a payment provider) and Chapter 9 (Laravel Cashier).
 */
class PlanController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('plan', [
            'plans' => array_map(fn (Plan $plan) => $plan->toArray(), Plan::cases()),
            'current' => $request->user()->plan->value,
            'cardCount' => $request->user()->cards()->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', Rule::enum(Plan::class)],
        ]);

        $user = $request->user();
        $plan = Plan::from($validated['plan']);

        // When downgrading, the current number of cards must fit the new limit.
        if ($user->cards()->count() > $plan->cardLimit()) {
            throw ValidationException::withMessages([
                'plan' => "To switch to the {$plan->label()} plan, first reduce your cards to {$plan->cardLimit()}.",
            ]);
        }

        $user->update(['plan' => $plan]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Your plan: {$plan->label()}"]);

        return to_route('plan.show');
    }
}
