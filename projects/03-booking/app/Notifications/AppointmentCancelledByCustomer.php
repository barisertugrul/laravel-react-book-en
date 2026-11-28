<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The email staff get when a customer cancels their appointment. */
class AppointmentCancelledByCustomer extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->appointment->loadMissing('service');

        return (new MailMessage)
            ->subject("Canceled: {$a->customer_name}, ".$a->starts_at->format('M j H:i'))
            ->line("{$a->customer_name} ({$a->customer_phone}) canceled their {$a->service->name} appointment on ".$a->starts_at->isoFormat('dddd, MMMM D, HH:mm').'.')
            ->line('The time is open for booking again.')
            ->action('Open the calendar', route('calendar', ['week' => $a->starts_at->startOfWeek()->toDateString()]));
    }
}
