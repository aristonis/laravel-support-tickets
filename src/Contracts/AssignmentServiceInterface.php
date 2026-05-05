<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Aristonis\LaravelSupportTickets\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface for assignment service business logic.
 */
interface AssignmentServiceInterface
{
    /**
     * Assign a ticket to a user.
     *
     * @param int $ticketId The ticket ID
     * @param Model $assignee The user to assign the ticket to
     * @param Model $assignedBy The user making the assignment
     * @param string|null $reason The reason for assignment
     */
    public function assign(int $ticketId, Model $assignee, Model $assignedBy, ?string $reason = null): TicketAssignment;

    /**
     * Unassign a ticket from its current assignee.
     *
     * @param int $ticketId The ticket ID
     * @param Model $user The user performing the unassignment
     */
    public function unassign(int $ticketId, Model $user): bool;

    /**
     * Reassign a ticket from one user to another.
     *
     * @param int $ticketId The ticket ID
     * @param Model $newAssignee The new assignee
     * @param Model $assignedBy The user making the reassignment
     * @param string|null $reason The reason for reassignment
     */
    public function reassign(int $ticketId, Model $newAssignee, Model $assignedBy, ?string $reason = null): TicketAssignment;

    /**
     * Get the assignment history for a ticket.
     *
     * @param int $ticketId The ticket ID
     * @return \Illuminate\Database\Eloquent\Collection<int, TicketAssignment>
     */
    public function getHistory(int $ticketId): \Illuminate\Database\Eloquent\Collection;

    /**
     * Check if a ticket is currently assigned.
     *
     * @param int $ticketId The ticket ID
     */
    public function isAssigned(int $ticketId): bool;

    /**
     * Get the current assignee of a ticket.
     *
     * @param int $ticketId The ticket ID
     */
    public function getCurrentAssignee(int $ticketId): ?Model;
}
