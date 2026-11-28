<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The team page, for admins only (role:admin on the route). */
class TeamController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('team', [
            'users' => User::withCount(['assignedTickets as open_tickets_count' => fn ($q) => $q->whereNotIn('status', ['delivered', 'cancelled'])])
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role']),
            'roles' => array_map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()], Role::cases()),
        ]);
    }

    /**
     * A new team member. Registration is closed, so an admin adds users.
     * The admin doesn't choose the password: the user gets a "set your password" link.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users')],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        $user = User::forceCreate([
            ...$validated,
            // A random password nobody knows; the user sets their own through the link
            'password' => Str::password(32),
            // An admin entered the email, so we treat it as verified
            'email_verified_at' => now(),
        ]);

        // We use Laravel's "forgot password" machinery for the invitation
        Password::sendResetLink(['email' => $user->email]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} was added and sent a link to set a password."]);

        return back();
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);

        // An admin who demotes themselves might leave nobody to run the dashboard
        if ($user->is($request->user()) && $validated['role'] !== Role::Admin->value) {
            return back()->withErrors(['role' => 'You can\'t remove your own admin role.']);
        }

        $user->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name}: {$user->role->label()}"]);

        return back();
    }
}
