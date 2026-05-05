<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface for permission/authorization service.
 */
interface PermissionServiceInterface
{
    /**
     * Check if a user can create tickets.
     *
     * @param Model $user The user to check
     */
    public function canCreate(Model $user): bool;

    /**
     * Check if a user can view a specific ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canView(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can update a specific ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canUpdate(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can delete a specific ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canDelete(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can assign a ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canAssign(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can change the status of a ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canChangeStatus(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can manage tags on a ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canManageTags(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can add comments to a ticket.
     *
     * @param Model $user The user to check
     * @param Ticket $ticket The ticket to check access for
     */
    public function canAddComment(Model $user, Ticket $ticket): bool;

    /**
     * Check if a user can view all tickets (not just their own).
     *
     * @param Model $user The user to check
     */
    public function canViewAll(Model $user): bool;

    /**
     * Check if a user can manage all tickets (not just their own).
     *
     * @param Model $user The user to check
     */
    public function canManageAll(Model $user): bool;
}
