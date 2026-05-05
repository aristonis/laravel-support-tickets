<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Models;

use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Enums\TicketType;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for Ticket model.
 */
class TicketTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a ticket can be created.
     */
    public function test_ticket_can_be_created(): void
    {
        $ticket = Ticket::factory()->create([
            'subject' => 'Test Ticket',
            'description' => 'This is a test ticket',
            'status' => TicketStatus::OPEN,
            'priority' => TicketPriority::NORMAL,
            'type' => TicketType::QUESTION,
        ]);

        $this->assertEquals('Test Ticket', $ticket->subject);
        $this->assertEquals(TicketStatus::OPEN, $ticket->status);
        $this->assertEquals(TicketPriority::NORMAL, $ticket->priority);
        $this->assertEquals(TicketType::QUESTION, $ticket->type);
    }

    /**
     * Test ticket status helper methods.
     */
    public function test_ticket_status_helpers(): void
    {
        $openTicket = Ticket::factory()->open()->create();
        $inProgressTicket = Ticket::factory()->inProgress()->create();
        $resolvedTicket = Ticket::factory()->resolved()->create();
        $closedTicket = Ticket::factory()->closed()->create();

        $this->assertTrue($openTicket->isOpen());
        $this->assertTrue($inProgressTicket->isInProgress());
        $this->assertTrue($resolvedTicket->isResolved());
        $this->assertTrue($closedTicket->isClosed());

        $this->assertTrue($openTicket->isActive());
        $this->assertFalse($resolvedTicket->isActive());
        $this->assertFalse($closedTicket->isActive());
    }

    /**
     * Test ticket assignment check.
     */
    public function test_ticket_assignment_check(): void
    {
        $assignedTicket = Ticket::factory()->assigned()->create();
        $unassignedTicket = Ticket::factory()->unassigned()->create();

        $this->assertTrue($assignedTicket->isAssigned());
        $this->assertFalse($unassignedTicket->isAssigned());
    }

    /**
     * Test high priority check.
     */
    public function test_high_priority_check(): void
    {
        $highPriorityTicket = Ticket::factory()->highPriority()->create();
        $normalTicket = Ticket::factory()->create(['priority' => TicketPriority::NORMAL]);

        $this->assertTrue($highPriorityTicket->isHighPriority());
        $this->assertFalse($normalTicket->isHighPriority());
    }

    /**
     * Test formatted ID attribute.
     */
    public function test_formatted_id_attribute(): void
    {
        $ticket = Ticket::factory()->create();

        $prefix = config('support-tickets.ticket.id_prefix', 'TKT-');
        $padding = config('support-tickets.ticket.id_padding', 5);

        $expectedId = $prefix . str_pad((string) $ticket->id, $padding, '0', STR_PAD_LEFT);
        $this->assertEquals($expectedId, $ticket->formatted_id);
    }

    /**
     * Test ticket user relationship.
     */
    public function test_ticket_has_user_relationship(): void
    {
        // This test would require a User model setup
        $ticket = Ticket::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\MorphTo::class, $ticket->user());
    }

    /**
     * Test ticket comments relationship.
     */
    public function test_ticket_has_comments_relationship(): void
    {
        $ticket = Ticket::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $ticket->comments());
    }

    /**
     * Test ticket can be marked as resolved.
     */
    public function test_ticket_can_be_marked_as_resolved(): void
    {
        $ticket = Ticket::factory()->open()->create();

        $ticket->markAsResolved();

        $this->assertEquals(TicketStatus::RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
    }

    /**
     * Test ticket can be marked as closed.
     */
    public function test_ticket_can_be_marked_as_closed(): void
    {
        $ticket = Ticket::factory()->open()->create();

        $ticket->markAsClosed();

        $this->assertEquals(TicketStatus::CLOSED, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
    }

    /**
     * Test scope for user.
     */
    public function test_scope_for_user(): void
    {
        // This test would require a proper User model setup
        $ticket = Ticket::factory()->create();

        $query = Ticket::query()->forUser($ticket->user);
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Builder::class, $query);
    }

    /**
     * Test scope open tickets.
     */
    public function test_scope_open(): void
    {
        Ticket::factory()->open()->count(3)->create();
        Ticket::factory()->resolved()->count(2)->create();

        $openTickets = Ticket::open()->get();

        $this->assertCount(3, $openTickets);
        $openTickets->each(fn ($t) => $this->assertEquals(TicketStatus::OPEN, $t->status));
    }

    /**
     * Test scope active tickets.
     */
    public function test_scope_active(): void
    {
        Ticket::factory()->open()->count(2)->create();
        Ticket::factory()->inProgress()->count(2)->create();
        Ticket::factory()->pending()->count(2)->create();
        Ticket::factory()->resolved()->count(2)->create();

        $activeTickets = Ticket::active()->get();

        $this->assertCount(6, $activeTickets);
    }

    /**
     * Test scope high priority.
     */
    public function test_scope_high_priority(): void
    {
        Ticket::factory()->highPriority()->count(3)->create();
        Ticket::factory()->create(['priority' => TicketPriority::NORMAL]);

        $highPriorityTickets = Ticket::highPriority()->get();

        $this->assertCount(3, $highPriorityTickets);
    }
}
