<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Policies;

use Aristonis\LaravelSupportTickets\Contracts\PermissionServiceInterface;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy for Ticket model authorization.
 */
class TicketPolicy
{
    use HandlesAuthorization;

    /**
     * The permission service.
     */
    protected PermissionServiceInterface $permissionService;

    /**
     * Create a new policy instance.
     */
    public function __construct(PermissionServiceInterface $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     * Determine if the user can create tickets.
     */
    public function create(Model $user): bool
    {
        return $this->permissionService->canCreate($user);
    }

    /**
     * Determine if the user can view a ticket.
     */
    public function view(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canView($user, $ticket);
    }

    /**
     * Determine if the user can update a ticket.
     */
    public function update(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canUpdate($user, $ticket);
    }

    /**
     * Determine if the user can delete a ticket.
     */
    public function delete(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canDelete($user, $ticket);
    }

    /**
     * Determine if the user can assign a ticket.
     */
    public function assign(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canAssign($user, $ticket);
    }

    /**
     * Determine if the user can change the status of a ticket.
     */
    public function changeStatus(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canChangeStatus($user, $ticket);
    }

    /**
     * Determine if the user can manage tags on a ticket.
     */
    public function manageTags(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canManageTags($user, $ticket);
    }

    /**
     * Determine if the user can add comments to a ticket.
     */
    public function addComment(Model $user, Ticket $ticket): bool
    {
        return $this->permissionService->canAddComment($user, $ticket);
    }

    /**
     * Determine if the user can view any tickets.
     */
    public function viewAny(Model $user): bool
    {
        return $this->permissionService->canViewAll($user);
    }

    /**
     * Determine if the user can restore a soft-deleted ticket.
     */
    public function restore(Model $user, Ticket $ticket): bool
    {
        // Only admins can restore deleted tickets
        return $this->permissionService->canManageAll($user);
    }

    /**
     * Determine if the user can permanently delete a ticket.
     */
    public function forceDelete(Model $user, Ticket $ticket): bool
    {
        // Only admins can permanently delete tickets
        return $this->permissionService->canManageAll($user);
    }
}
