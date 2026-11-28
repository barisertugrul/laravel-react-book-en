<?php

namespace Tests\Unit;

use App\Enums\TicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    public static function allowed(): array
    {
        return [
            'diagnose' => [TicketStatus::Received, TicketStatus::Diagnosing],
            'wait for approval' => [TicketStatus::Diagnosing, TicketStatus::WaitingApproval],
            'ready' => [TicketStatus::Repairing, TicketStatus::Ready],
            'return the device' => [TicketStatus::Cancelled, TicketStatus::Delivered],
            'failed final test: back to repair' => [TicketStatus::Ready, TicketStatus::Repairing],
        ];
    }

    public static function forbidden(): array
    {
        return [
            'skipping a step' => [TicketStatus::Received, TicketStatus::Ready],
            'going backwards' => [TicketStatus::Repairing, TicketStatus::Diagnosing],
            'closed ticket' => [TicketStatus::Delivered, TicketStatus::Received],
            'cancel during repair' => [TicketStatus::Repairing, TicketStatus::Cancelled],
        ];
    }

    #[DataProvider('allowed')]
    public function test_allowed_transitions(TicketStatus $from, TicketStatus $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    #[DataProvider('forbidden')]
    public function test_forbidden_transitions(TicketStatus $from, TicketStatus $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));
    }

    public function test_every_status_is_reachable_from_received(): void
    {
        // The state machine must have no "dead" statuses that nothing leads to
        $reached = [TicketStatus::Received];
        for ($i = 0; $i < count($reached); $i++) {
            foreach ($reached[$i]->transitions() as $next) {
                if (! in_array($next, $reached, true)) {
                    $reached[] = $next;
                }
            }
        }

        $this->assertEqualsCanonicalizing(TicketStatus::cases(), $reached);
    }
}
