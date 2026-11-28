<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** ShouldQueue: the notification is sent by the queue worker, not during the request. */
class AppointmentBooked extends Notification implements ShouldQueue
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
            ->subject('You\'re booked: '.$a->starts_at->isoFormat('dddd, MMMM D, HH:mm'))
            ->greeting("Hi {$a->customer_name},")
            ->line('Your appointment is booked. See you soon!')
            ->line("**Service:** {$a->service->name} ({$a->service->duration} min)")
            ->line('**Date:** '.$a->starts_at->isoFormat('dddd, MMMM D, YYYY'))
            ->line('**Time:** '.$a->starts_at->format('H:i').' - '.$a->ends_at->format('H:i'))
            ->action('Cancel appointment', $a->cancelUrl())
            ->line('If you can\'t make it, please cancel with the button above so another customer can take the time.')
            ->salutation(config('app.name'));
    }
}
