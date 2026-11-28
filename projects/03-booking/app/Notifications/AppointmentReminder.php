<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminder extends Notification implements ShouldQueue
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
            ->subject('See you tomorrow at '.$a->starts_at->format('H:i'))
            ->greeting("Hi {$a->customer_name},")
            ->line("A quick reminder of your {$a->service->name} appointment tomorrow at **{$a->starts_at->format('H:i')}**.")
            ->action('Cancel appointment', $a->cancelUrl())
            ->salutation(config('app.name'));
    }
}
