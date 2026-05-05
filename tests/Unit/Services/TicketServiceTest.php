<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Services;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Exceptions\PermissionDeniedException;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Repositories\TicketRepository;
use Aristonis\LaravelSupportTickets\Services\PermissionService;
use Aristonis\LaravelSupportTickets\Services\TicketService;
use Aristonis\LaravelSupportTickets\Services\UserService;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

/**
 * Tests for TicketService.
 */
class TicketServiceTest extends TestCase
{
    use RefreshDatabase;

    protected TicketService $service;
    protected TicketRepository $repository;
    protected PermissionService $permissionService;
    protected UserService $userService;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new TicketRepository();
        $this->permissionService = new PermissionService();
        $this->userService = new UserService();

        $this->service = new TicketService(
            $this->repository,
            $this->permissionService,
            $this->userService
        );
    }

    /**
     * Test service can be instantiated.
     */
    public function test_service_can_be_instantiated(): void
    {
        $this->assertInstanceOf(TicketService::class, $this->service);
    }

    /**
     * Test find method.
     */
    public function test_find_returns_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $found = $this->service->find($ticket->id);

        $this->assertNotNull($found);
        $this->assertEquals($ticket->id, $found->id);
    }

    /**
     * Test getStatistics method.
     */
    public function test_get_statistics_returns_array(): void
    {
        Ticket::factory()->count(5)->create();

        $stats = $this->service->getStatistics();

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('open', $stats);
        $this->assertArrayHasKey('in_progress', $stats);
        $this->assertArrayHasKey('pending', $stats);
        $this->assertArrayHasKey('resolved', $stats);
        $this->assertArrayHasKey('closed', $stats);
    }

    /**
     * Test search method.
     */
    public function test_search_returns_collection(): void
    {
        Ticket::factory()->create(['subject' => 'Test Search Ticket']);

        $results = $this->service->search('Test Search');

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $results);
    }

    /**
     * Test changeStatus method updates status.
     */
    public function test_change_status_updates_ticket(): void
    {
        $ticket = Ticket::factory()->open()->create();

        // Create a mock user
        $user = new \stdClass();
        $user->id = 1;

        $updated = $this->service->changeStatus($ticket->id, TicketStatus::IN_PROGRESS);

        $this->assertEquals(TicketStatus::IN_PROGRESS, $updated->status);
    }

    /**
     * Test findByUser method.
     */
    public function test_find_by_user(): void
    {
        $tickets = Ticket::factory()->count(3)->create();

        if ($tickets->isNotEmpty()) {
            $firstTicket = $tickets->first();
            $user = $firstTicket->user;

            if ($user) {
                $found = $this->service->findByUser($user);
                $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $found);
            }
        }
    }
}
