<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface for ticket service business logic.
 */
interface TicketServiceInterface
{
    /**
     * Create a new ticket.
     *
     * @param array<string, mixed> $data The ticket data
     * @param Model $user The user creating the ticket
     */
    public function create(array $data, Model $user): Ticket;

    /**
     * Update an existing ticket.
     *
     * @param int $id The ticket ID
     * @param array<string, mixed> $data The update data
     * @param Model|null $user The user performing the update (for permission checks)
     */
    public function update(int $id, array $data, ?Model $user = null): Ticket;

    /**
     * Delete a ticket.
     *
     * @param int $id The ticket ID
     * @param Model|null $user The user performing the deletion (for permission checks)
     */
    public function delete(int $id, ?Model $user = null): bool;

    /**
     * Find a ticket by ID.
     *
     * @param int $id The ticket ID
     * @param array $relations Relations to eager load
     */
    public function find(int $id, array $relations = []): ?Ticket;

    /**
     * Find all tickets for a specific user.
     *
     * @param Model $user The user model
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Ticket>
     */
    public function findByUser(Model $user, array $filters = []): Collection;

    /**
     * Change the status of a ticket.
     *
     * @param int $id The ticket ID
     * @param TicketStatus $status The new status
     * @param Model|null $user The user performing the action
     */
    public function changeStatus(int $id, TicketStatus $status, ?Model $user = null): Ticket;

    /**
     * Assign a ticket to a user.
     *
     * @param int $id The ticket ID
     * @param Model $assignee The user to assign the ticket to
     * @param Model $assignedBy The user making the assignment
     * @param string|null $reason The reason for assignment
     */
    public function assign(int $id, Model $assignee, Model $assignedBy, ?string $reason = null): TicketAssignment;

    /**
     * Unassign a ticket.
     *
     * @param int $id The ticket ID
     * @param Model $user The user performing the unassignment
     */
    public function unassign(int $id, Model $user): bool;

    /**
     * Get ticket statistics.
     *
     * @return array<string, mixed>
     */
    public function getStatistics(): array;

    /**
     * Search tickets.
     *
     * @param string $query The search query
     * @param array<string, mixed> $filters Additional filters
     * @return Collection<int, Ticket>
     */
    public function search(string $query, array $filters = []): Collection;
}
