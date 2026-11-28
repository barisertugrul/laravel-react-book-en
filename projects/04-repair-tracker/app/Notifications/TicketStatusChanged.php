<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  TicketStatus  $status  The status this notification was created for
     */
    public function __construct(public Ticket $ticket, public TicketStatus $status, public ?string $note = null) {}

    /**
     * The queue worker calls this right before sending the email.
     * If the status has changed in the meantime (e.g. the technician undid it), nothing is sent.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->ticket->fresh()?->status === $this->status;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->ticket;

        $mail = (new MailMessage)
            ->subject("{$t->code}: {$t->status->label()}")
            ->greeting("Merhaba {$notifiable->name},")
            ->line("The status of your {$t->brand} {$t->model} has been updated: **{$t->status->label()}**");

        $mail = match ($t->status) {
            TicketStatus::WaitingApproval => $mail->line('Estimated cost: '.self::usd($t->estimated_cost).'. Please call us to approve the repair.'),
            TicketStatus::Ready => $mail->line('Your device is ready for pickup. Cost: '.self::usd($t->final_cost)),
            default => $mail,
        };

        if ($this->note) {
            $mail->line("Not: {$this->note}");
        }

        return $mail
            ->action('View repair status', $t->tracking_url)
            ->salutation(config('app.name'));
    }

    /** 1250.5 → "$1,250.50" */
    public static function usd(?string $amount): string
    {
        return '$'.number_format((float) $amount, 2);
    }
}
