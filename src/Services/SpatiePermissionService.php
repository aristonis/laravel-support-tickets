<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * Spatie Permission service implementation.
 *
 * This service integrates with the Spatie Laravel Permission package.
 * It is only used when Spatie Permission is installed and configured.
 */
class SpatiePermissionService extends PermissionService
{
    /**
     * Create a new Spatie permission service instance.
     */
    public function __construct()
    {
        parent::__construct();
        $this->driver = 'spatie';
    }

    /**
     * @inheritDoc
     */
    public function canCreate(Model $user): bool
    {
        $permission = config('support-tickets.permissions.spatie_permissions.create', 'ticket.create');

        return $user->can($permission);
    }

    /**
     * @inheritDoc
     */
    public function canView(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        // Check global view-all permission
        $viewAllPermission = config('support-tickets.permissions.spatie_permissions.view_all', 'ticket.view-all');
        if ($user->can($viewAllPermission)) {
            return true;
        }

        // Check view-assigned permission
        $viewAssignedPermission = config('support-tickets.permissions.spatie_permissions.view_assigned', 'ticket.view-assigned');
        if ($user->can($viewAssignedPermission) && $this->isAssignedToUser($ticket, $user)) {
            return true;
        }

        // Check view-own permission
        $viewOwnPermission = config('support-tickets.permissions.spatie_permissions.view_own', 'ticket.view-own');
        if ($user->can($viewOwnPermission) && $this->isOwnedByUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canUpdate(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        // Check global update-all permission
        $updateAllPermission = config('support-tickets.permissions.spatie_permissions.update_all', 'ticket.update-all');
        if ($user->can($updateAllPermission)) {
            return true;
        }

        // Check update-assigned permission
        $updateAssignedPermission = config('support-tickets.permissions.spatie_permissions.update_assigned', 'ticket.update-assigned');
        if ($user->can($updateAssignedPermission) && $this->isAssignedToUser($ticket, $user)) {
            return true;
        }

        // Check update-own permission
        $updateOwnPermission = config('support-tickets.permissions.spatie_permissions.update_own', 'ticket.update-own');
        if ($user->can($updateOwnPermission) && $this->isOwnedByUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canDelete(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        $deleteAllPermission = config('support-tickets.permissions.spatie_permissions.delete_all', 'ticket.delete-all');
        if ($user->can($deleteAllPermission)) {
            return true;
        }

        $deleteOwnPermission = config('support-tickets.permissions.spatie_permissions.delete_own', 'ticket.delete-own');
        if ($user->can($deleteOwnPermission) && $this->isOwnedByUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canAssign(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        $assignAllPermission = config('support-tickets.permissions.spatie_permissions.assign_all', 'ticket.assign-all');
        if ($user->can($assignAllPermission)) {
            return true;
        }

        $assignSelfPermission = config('support-tickets.permissions.spatie_permissions.assign_self', 'ticket.assign-self');
        if ($user->can($assignSelfPermission)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canChangeStatus(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        $changeStatusAllPermission = config('support-tickets.permissions.spatie_permissions.change_status_all', 'ticket.change-status-all');
        if ($user->can($changeStatusAllPermission)) {
            return true;
        }

        $changeStatusAssignedPermission = config('support-tickets.permissions.spatie_permissions.change_status_assigned', 'ticket.change-status-assigned');
        if ($user->can($changeStatusAssignedPermission) && $this->isAssignedToUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canManageTags(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        $manageTagsPermission = config('support-tickets.permissions.spatie_permissions.manage_tags', 'ticket.manage-tags');

        return $user->can($manageTagsPermission);
    }

    /**
     * @inheritDoc
     */
    public function canAddComment(Model $user, \Aristonis\LaravelSupportTickets\Models\Ticket $ticket): bool
    {
        $addCommentPermission = config('support-tickets.permissions.spatie_permissions.add_comment', 'ticket.add-comment');

        if ($user->can($addCommentPermission)) {
            return true;
        }

        // Fallback to view permission
        return $this->canView($user, $ticket);
    }

    /**
     * @inheritDoc
     */
    public function canViewAll(Model $user): bool
    {
        $permission = config('support-tickets.permissions.spatie_permissions.view_all', 'ticket.view-all');

        return $user->can($permission);
    }

    /**
     * @inheritDoc
     */
    public function canManageAll(Model $user): bool
    {
        $updateAllPermission = config('support-tickets.permissions.spatie_permissions.update_all', 'ticket.update-all');
        $assignAllPermission = config('support-tickets.permissions.spatie_permissions.assign_all', 'ticket.assign-all');

        return $user->can($updateAllPermission) && $user->can($assignAllPermission);
    }

    /**
     * Assign a role to a user.
     *
     * @param Model $user The user model
     * @param string $role The role name
     */
    public function assignRole(Model $user, string $role): void
    {
        if (method_exists($user, 'assignRole')) {
            $user->assignRole($role);
        }
    }

    /**
     * Remove a role from a user.
     *
     * @param Model $user The user model
     * @param string $role The role name
     */
    public function removeRole(Model $user, string $role): void
    {
        if (method_exists($user, 'removeRole')) {
            $user->removeRole($role);
        }
    }

    /**
     * Check if a user has a specific role.
     *
     * @param Model $user The user model
     * @param string $role The role name
     */
    public function hasRole(Model $user, string $role): bool
    {
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole($role);
        }

        return false;
    }

    /**
     * Get all roles for a user.
     *
     * @param Model $user The user model
     * @return array<string>
     */
    public function getRoles(Model $user): array
    {
        if (method_exists($user, 'getRoleNames')) {
            return $user->getRoleNames()->toArray();
        }

        return [];
    }
}
