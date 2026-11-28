<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The email a customer gets when the business cancels their appointment. */
class AppointmentCancelled extends Notification implements ShouldQueue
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
            ->subject('Your appointment was canceled')
            ->greeting("Hi {$a->customer_name},")
            ->line("We're sorry: we had to cancel your {$a->service->name} appointment on ".$a->starts_at->isoFormat('dddd, MMMM D, HH:mm').'.')
            ->action('Book a new time', route('home'))
            ->salutation(config('app.name'));
    }
}
