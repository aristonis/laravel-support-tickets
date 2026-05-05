<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface for ticket repository operations.
 */
interface TicketRepositoryInterface
{
    /**
     * Find a ticket by ID.
     *
     * @param int $id The ticket ID
     * @param array $relations Relations to eager load
     */
    public function find(int $id, array $relations = []): ?Ticket;

    /**
     * Find a ticket by ID or throw an exception.
     *
     * @param int $id The ticket ID
     * @param array $relations Relations to eager load
     * @throws \Aristonis\LaravelSupportTickets\Exceptions\TicketNotFoundException
     */
    public function findOrFail(int $id, array $relations = []): Ticket;

    /**
     * Create a new ticket.
     *
     * @param array<string, mixed> $data The ticket data
     */
    public function create(array $data): Ticket;

    /**
     * Update an existing ticket.
     *
     * @param int $id The ticket ID
     * @param array<string, mixed> $data The update data
     */
    public function update(int $id, array $data): Ticket;

    /**
     * Delete a ticket.
     *
     * @param int $id The ticket ID
     */
    public function delete(int $id): bool;

    /**
     * Find all tickets for a specific user.
     *
     * @param Model $user The user model
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Ticket>
     */
    public function findByUser(Model $user, array $filters = []): Collection;

    /**
     * Find all tickets assigned to a specific user.
     *
     * @param Model $user The user model
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Ticket>
     */
    public function findAssignedToUser(Model $user, array $filters = []): Collection;

    /**
     * Find tickets by status.
     *
     * @param TicketStatus $status The ticket status
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Ticket>
     */
    public function findByStatus(TicketStatus $status, array $filters = []): Collection;

    /**
     * Get all tickets with pagination support.
     *
     * @param array<string, mixed> $filters Query filters
     * @param int $perPage Items per page
     */
    public function paginate(array $filters = [], int $perPage = 15);

    /**
     * Count tickets by status.
     *
     * @return array<string, int>
     */
    public function countByStatus(): array;

    /**
     * Search tickets by query.
     *
     * @param string $query The search query
     * @param array<string, mixed> $filters Additional filters
     * @return Collection<int, Ticket>
     */
    public function search(string $query, array $filters = []): Collection;
}
