<?php

use App\Http\Controllers\Admin\AppointmentStatusController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\WorkingHoursController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CancelAppointmentController;
use App\Models\Appointment;
use App\Notifications\AppointmentBooked;
use Illuminate\Support\Facades\Route;

// --- Customer side (no sign-in needed) ---------------------------------------
Route::get('/', [BookingController::class, 'show'])->name('home'); // the kit's auth pages use the name 'home'
Route::post('booking', [BookingController::class, 'store'])
    ->middleware('throttle:10,1') // at most 10 attempts per minute from one IP
    ->name('booking.store');
Route::get('booking/{appointment}/done', [BookingController::class, 'success'])
    ->middleware('signed')
    ->name('booking.success');
Route::get('booking/{appointment}/cancel', [CancelAppointmentController::class, 'show'])
    ->middleware('signed')
    ->name('booking.cancel');
Route::post('booking/{appointment}/cancel', [CancelAppointmentController::class, 'destroy'])
    ->middleware('signed');

// --- Business dashboard -------------------------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/calendar')->name('dashboard');
    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::patch('appointments/{appointment}/status', AppointmentStatusController::class)->name('appointments.status');
    Route::resource('services', ServiceController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('working-hours', [WorkingHoursController::class, 'edit'])->name('working-hours.edit');
    Route::put('working-hours', [WorkingHoursController::class, 'update'])->name('working-hours.update');
});

// --- Local development only: email preview -----------------------------------
if (app()->isLocal()) {
    Route::get('dev/mail/booking', function () {
        $appointment = Appointment::with('service')->latest()->firstOrFail();

        return (new AppointmentBooked($appointment))->toMail($appointment);
    });
}

require __DIR__.'/settings.php';
