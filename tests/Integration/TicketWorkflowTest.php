<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Integration;

use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Enums\TicketType;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Integration tests for complete ticket workflows.
 */
class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test complete ticket lifecycle.
     */
    public function test_complete_ticket_lifecycle(): void
    {
        // Create a ticket
        $ticket = Ticket::factory()->create([
            'subject' => 'Integration Test Ticket',
            'status' => TicketStatus::OPEN,
            'priority' => TicketPriority::NORMAL,
            'type' => TicketType::BUG,
        ]);

        $this->assertEquals(TicketStatus::OPEN, $ticket->status);

        // Update the ticket
        $ticket->update(['subject' => 'Updated Subject']);
        $this->assertEquals('Updated Subject', $ticket->subject);

        // Change status to in progress
        $ticket->update(['status' => TicketStatus::IN_PROGRESS]);
        $this->assertEquals(TicketStatus::IN_PROGRESS, $ticket->status);

        // Mark as resolved
        $ticket->markAsResolved();
        $this->assertEquals(TicketStatus::RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        // Mark as closed
        $ticket->markAsClosed();
        $this->assertEquals(TicketStatus::CLOSED, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
    }

    /**
     * Test ticket with comments.
     */
    public function test_ticket_with_comments(): void
    {
        $ticket = Ticket::factory()->create();

        // Add comments
        $comment1 = $ticket->comments()->create([
            'content' => 'First comment',
            'user_id' => 1,
            'user_type' => \App\Models\User::class,
        ]);

        $comment2 = $ticket->comments()->create([
            'content' => 'Second comment',
            'user_id' => 2,
            'user_type' => \App\Models\User::class,
        ]);

        $this->assertCount(2, $ticket->comments);
        $this->assertEquals('First comment', $comment1->content);
        $this->assertEquals('Second comment', $comment2->content);
    }

    /**
     * Test ticket filtering by multiple criteria.
     */
    public function test_ticket_filtering(): void
    {
        // Create tickets with different attributes
        Ticket::factory()->create([
            'status' => TicketStatus::OPEN,
            'priority' => TicketPriority::HIGH,
        ]);

        Ticket::factory()->create([
            'status' => TicketStatus::OPEN,
            'priority' => TicketPriority::NORMAL,
        ]);

        Ticket::factory()->create([
            'status' => TicketStatus::RESOLVED,
            'priority' => TicketPriority::HIGH,
        ]);

        // Filter by status
        $openTickets = Ticket::where('status', TicketStatus::OPEN)->get();
        $this->assertCount(2, $openTickets);

        // Filter by priority
        $highPriorityTickets = Ticket::where('priority', TicketPriority::HIGH)->get();
        $this->assertCount(2, $highPriorityTickets);

        // Combined filter
        $openHighPriority = Ticket::where('status', TicketStatus::OPEN)
            ->where('priority', TicketPriority::HIGH)
            ->get();
        $this->assertCount(1, $openHighPriority);
    }

    /**
     * Test ticket statistics.
     */
    public function test_ticket_statistics(): void
    {
        Ticket::factory()->open()->count(5)->create();
        Ticket::factory()->inProgress()->count(3)->create();
        Ticket::factory()->pending()->count(2)->create();
        Ticket::factory()->resolved()->count(4)->create();
        Ticket::factory()->closed()->count(1)->create();

        $stats = [
            'open' => Ticket::where('status', TicketStatus::OPEN)->count(),
            'in_progress' => Ticket::where('status', TicketStatus::IN_PROGRESS)->count(),
            'pending' => Ticket::where('status', TicketStatus::PENDING)->count(),
            'resolved' => Ticket::where('status', TicketStatus::RESOLVED)->count(),
            'closed' => Ticket::where('status', TicketStatus::CLOSED)->count(),
            'total' => Ticket::count(),
        ];

        $this->assertEquals(5, $stats['open']);
        $this->assertEquals(3, $stats['in_progress']);
        $this->assertEquals(2, $stats['pending']);
        $this->assertEquals(4, $stats['resolved']);
        $this->assertEquals(1, $stats['closed']);
        $this->assertEquals(15, $stats['total']);
    }

    /**
     * Test soft deletes.
     */
    public function test_ticket_soft_deletes(): void
    {
        $ticket = Ticket::factory()->create();

        $ticket->delete();

        // Should be soft deleted
        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);

        // Should not appear in normal query
        $this->assertNull(Ticket::find($ticket->id));

        // Should appear with trashed
        $withTrashed = Ticket::withTrashed()->find($ticket->id);
        $this->assertNotNull($withTrashed);
    }

    /**
     * Test ticket type enum labels.
     */
    public function test_ticket_type_labels(): void
    {
        $this->assertEquals('Question', TicketType::QUESTION->label());
        $this->assertEquals('Bug', TicketType::BUG->label());
        $this->assertEquals('Feature Request', TicketType::FEATURE->label());
        $this->assertEquals('Incident', TicketType::INCIDENT->label());
    }

    /**
     * Test ticket priority weights.
     */
    public function test_ticket_priority_weights(): void
    {
        $this->assertEquals(1, TicketPriority::LOW->weight());
        $this->assertEquals(2, TicketPriority::NORMAL->weight());
        $this->assertEquals(3, TicketPriority::HIGH->weight());
        $this->assertEquals(4, TicketPriority::URGENT->weight());
    }
}
