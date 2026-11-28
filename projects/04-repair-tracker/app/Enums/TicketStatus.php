<?php

namespace App\Enums;

/**
 * The life cycle of a repair ticket: a simple state machine.
 * Every status knows which statuses it can move to.
 *
 *   received → diagnosing → waiting_approval → repairing ⇄ ready → delivered
 *        └────────┴──────────────┴──→ cancelled ──→ delivered (device returned)
 *
 * ready → repairing: if the final test fails, the device goes back to repair (a reason is required).
 * This isn't an "undo"; it's a legitimate step in the workflow.
 */
enum TicketStatus: string
{
    case Received = 'received';
    case Diagnosing = 'diagnosing';
    case WaitingApproval = 'waiting_approval';
    case Repairing = 'repairing';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Diagnosing => 'Diagnosing',
            self::WaitingApproval => 'Waiting for approval',
            self::Repairing => 'Repairing',
            self::Ready => 'Ready for pickup',
            self::Delivered => 'Picked up',
            self::Cancelled => 'Cancelled',
        };
    }

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::Received => [self::Diagnosing, self::Cancelled],
            self::Diagnosing => [self::WaitingApproval, self::Repairing, self::Cancelled],
            self::WaitingApproval => [self::Repairing, self::Cancelled],
            self::Repairing => [self::Ready],
            self::Ready => [self::Delivered, self::Repairing],
            self::Cancelled => [self::Delivered],
            self::Delivered => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    /** Does this transition require a note (a reason)? */
    public function requiresReason(self $next): bool
    {
        return $next === self::Cancelled || ($this === self::Ready && $next === self::Repairing);
    }

    /** Transitions that affect the customer, so the interface asks for confirmation. */
    public function needsConfirmation(): bool
    {
        return in_array($this, [self::Ready, self::Delivered, self::Cancelled], true);
    }

    /** Statuses the customer is told about by email. */
    public function notifiesCustomer(): bool
    {
        return in_array($this, [self::WaitingApproval, self::Ready, self::Cancelled], true);
    }

    /** Tickets that aren't closed yet: work in progress. */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /** Every status for React: value and label. */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
