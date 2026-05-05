<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Services;

use Aristonis\LaravelSupportTickets\Models\Comment;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Repositories\CommentRepository;
use Aristonis\LaravelSupportTickets\Repositories\TicketRepository;
use Aristonis\LaravelSupportTickets\Services\CommentService;
use Aristonis\LaravelSupportTickets\Services\PermissionService;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for CommentService.
 */
class CommentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CommentService $service;
    protected CommentRepository $commentRepository;
    protected TicketRepository $ticketRepository;
    protected PermissionService $permissionService;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->commentRepository = new CommentRepository();
        $this->ticketRepository = new TicketRepository();
        $this->permissionService = new PermissionService();

        $this->service = new CommentService(
            $this->commentRepository,
            $this->permissionService,
            $this->ticketRepository
        );
    }

    /**
     * Test service can be instantiated.
     */
    public function test_service_can_be_instantiated(): void
    {
        $this->assertInstanceOf(CommentService::class, $this->service);
    }

    /**
     * Test findByTicket method.
     */
    public function test_find_by_ticket_returns_collection(): void
    {
        $ticket = Ticket::factory()->create();
        Comment::factory()->count(3)->create(['ticket_id' => $ticket->id]);

        $comments = $this->service->findByTicket($ticket->id);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $comments);
        $this->assertCount(3, $comments);
    }

    /**
     * Test getStatistics method.
     */
    public function test_get_statistics_returns_array(): void
    {
        $ticket = Ticket::factory()->create();
        Comment::factory()->count(5)->create(['ticket_id' => $ticket->id]);

        $stats = $this->service->getStatistics($ticket->id);

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('internal', $stats);
        $this->assertArrayHasKey('public', $stats);
        $this->assertArrayHasKey('with_attachments', $stats);
    }
}
