<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $service_id
 * @property string $customer_name
 * @property string $customer_email
 * @property string $customer_phone
 * @property string|null $note
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property AppointmentStatus $status
 * @property CarbonImmutable|null $reminder_sent_at
 */
#[Fillable(['service_id', 'customer_name', 'customer_email', 'customer_phone', 'note', 'starts_at', 'ends_at', 'status', 'reminder_sent_at'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Appointments that aren't canceled, i.e. that keep the time booked. */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', '!=', AppointmentStatus::Cancelled);
    }

    /**
     * Appointments that overlap the given time range.
     * Two ranges overlap when each one starts before the other ends:
     *   A.start < B.end  AND  B.start < A.end
     */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /** Notifications go to the customer's email address. */
    public function routeNotificationForMail(): string
    {
        return $this->customer_email;
    }

    /**
     * A signed link that lets customers cancel without signing in.
     * It is valid until the appointment starts; changing the address breaks the signature.
     */
    public function cancelUrl(): string
    {
        return URL::temporarySignedRoute('booking.cancel', $this->starts_at, ['appointment' => $this->id]);
    }
}
