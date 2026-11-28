<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentCancelledByCustomer;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Canceling an appointment through the signed link in the email.
 * The "signed" middleware returns 403 if the link was changed or has expired.
 */
class CancelAppointmentController extends Controller
{
    public function show(Request $request, Appointment $appointment): Response
    {
        return Inertia::render('booking/cancel', [
            'appointment' => $appointment->load('service'),
            // The form posts to the same address, signature included
            'action' => $request->fullUrl(),
        ]);
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        if ($appointment->status === AppointmentStatus::Confirmed) {
            $appointment->update(['status' => AppointmentStatus::Cancelled]);

            // In the first version, the business only noticed a cancellation by looking at the calendar.
            Notification::send(User::all(), new AppointmentCancelledByCustomer($appointment));
        }

        return back();
    }
}
