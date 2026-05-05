<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Repositories;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Repositories\TicketRepository;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for TicketRepository.
 */
class TicketRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected TicketRepository $repository;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new TicketRepository();
    }

    /**
     * Test find method.
     */
    public function test_find_returns_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $found = $this->repository->find($ticket->id);

        $this->assertNotNull($found);
        $this->assertEquals($ticket->id, $found->id);
    }

    /**
     * Test find returns null for non-existent ticket.
     */
    public function test_find_returns_null_for_non_existent(): void
    {
        $found = $this->repository->find(99999);

        $this->assertNull($found);
    }

    /**
     * Test findOrFail throws exception for non-existent ticket.
     */
    public function test_find_or_null_throws_exception(): void
    {
        $this->expectException(\Aristonis\LaravelSupportTickets\Exceptions\TicketNotFoundException::class);

        $this->repository->findOrFail(99999);
    }

    /**
     * Test create method.
     */
    public function test_create_creates_ticket(): void
    {
        $data = [
            'subject' => 'Test Subject',
            'description' => 'Test Description',
            'status' => TicketStatus::OPEN->value,
            'priority' => 'normal',
            'type' => 'question',
            'user_id' => 1,
            'user_type' => \App\Models\User::class,
        ];

        $ticket = $this->repository->create($data);

        $this->assertNotNull($ticket);
        $this->assertEquals('Test Subject', $ticket->subject);
        $this->assertDatabaseHas('tickets', ['subject' => 'Test Subject']);
    }

    /**
     * Test update method.
     */
    public function test_update_modifies_ticket(): void
    {
        $ticket = Ticket::factory()->create(['subject' => 'Original Subject']);

        $updated = $this->repository->update($ticket->id, ['subject' => 'Updated Subject']);

        $this->assertEquals('Updated Subject', $updated->subject);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'subject' => 'Updated Subject']);
    }

    /**
     * Test delete method.
     */
    public function test_delete_removes_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $result = $this->repository->delete($ticket->id);

        $this->assertTrue($result);
        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
    }

    /**
     * Test findByStatus method.
     */
    public function test_find_by_status(): void
    {
        Ticket::factory()->open()->count(3)->create();
        Ticket::factory()->resolved()->count(2)->create();

        $openTickets = $this->repository->findByStatus(TicketStatus::OPEN);

        $this->assertCount(3, $openTickets);
        $openTickets->each(fn ($t) => $this->assertEquals(TicketStatus::OPEN, $t->status));
    }

    /**
     * Test countByStatus method.
     */
    public function test_count_by_status(): void
    {
        Ticket::factory()->open()->count(2)->create();
        Ticket::factory()->inProgress()->count(3)->create();
        Ticket::factory()->resolved()->count(1)->create();

        $counts = $this->repository->countByStatus();

        $this->assertEquals(2, $counts['open']);
        $this->assertEquals(3, $counts['in_progress']);
        $this->assertEquals(1, $counts['resolved']);
    }
}
