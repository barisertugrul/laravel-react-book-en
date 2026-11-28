<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Notifications\AppointmentBooked;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every step of booking in one class: lock, check again, save, notify.
 * The controller only calls this class; an API or a command could do the same job later.
 */
class BookAppointment
{
    public function __construct(private Availability $availability) {}

    /**
     * @param  array{customer_name: string, customer_email: string, customer_phone: string, note?: string|null}  $customer
     */
    public function handle(Service $service, CarbonImmutable $startsAt, array $customer): Appointment
    {
        // A short lock makes booking requests for the same day run one after another.
        // Even if two customers click the same time in the same second, only one is saved.
        $lock = Cache::lock('booking:'.$startsAt->toDateString(), 10);

        $appointment = $lock->block(5, function () use ($service, $startsAt, $customer) {
            // The time may have been taken since the customer opened the page: check again on the server.
            if (! in_array($startsAt->format('H:i'), $this->availability->slots($service, $startsAt), true)) {
                throw ValidationException::withMessages([
                    'time' => 'This time was just taken. Please choose another time.',
                ]);
            }

            return DB::transaction(fn () => Appointment::create([
                ...$customer,
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($service->duration),
                'status' => AppointmentStatus::Confirmed,
            ]));
        });

        // The email goes to the queue; the customer doesn't wait for it to be sent.
        $appointment->notify(new AppointmentBooked($appointment));

        return $appointment;
    }
}
