<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Services;

use Aristonis\LaravelSupportTickets\Contracts\PermissionServiceInterface;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;

/**
 * Base permission service implementation using config-based roles.
 */
class PermissionService implements PermissionServiceInterface
{
    /**
     * The permission driver type.
     */
    protected string $driver;

    /**
     * Create a new permission service instance.
     */
    public function __construct()
    {
        $this->driver = config('support-tickets.permissions.driver', 'config');
    }

    /**
     * @inheritDoc
     */
    public function canCreate(Model $user): bool
    {
        if ($this->driver === 'spatie') {
            return $this->checkSpatiePermission($user, 'ticket.create');
        }

        return $this->checkConfigPermission($user, 'create');
    }

    /**
     * @inheritDoc
     */
    public function canView(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            // Check if user can view all tickets
            if ($user->can('ticket.view-all')) {
                return true;
            }

            // Check if user can view assigned tickets and is assigned
            if ($user->can('ticket.view-assigned') && $this->isAssignedToUser($ticket, $user)) {
                return true;
            }

            // Check if user can view own tickets and owns this ticket
            if ($user->can('ticket.view-own') && $this->isOwnedByUser($ticket, $user)) {
                return true;
            }

            return false;
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'agent') && $this->isAssignedToUser($ticket, $user)) {
            return true;
        }

        if ($this->hasRole($user, 'user') && $this->isOwnedByUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canUpdate(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            // Check if user can update all tickets
            if ($user->can('ticket.update-all')) {
                return true;
            }

            // Check if user can update assigned tickets and is assigned
            if ($user->can('ticket.update-assigned') && $this->isAssignedToUser($ticket, $user)) {
                return true;
            }

            // Check if user can update own tickets and owns this ticket
            if ($user->can('ticket.update-own') && $this->isOwnedByUser($ticket, $user)) {
                return true;
            }

            return false;
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'agent') && $this->isAssignedToUser($ticket, $user)) {
            return true;
        }

        if ($this->hasRole($user, 'user') && $this->isOwnedByUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canDelete(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            if ($user->can('ticket.delete-all')) {
                return true;
            }

            if ($user->can('ticket.delete-own') && $this->isOwnedByUser($ticket, $user)) {
                return true;
            }

            return false;
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'user') && $this->isOwnedByUser($ticket, $user)) {
            // Only allow users to delete their own tickets if configured
            return config('support-tickets.permissions.roles.user', [])
                && in_array('delete-own', config('support-tickets.permissions.roles.user', []));
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canAssign(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            if ($user->can('ticket.assign-all')) {
                return true;
            }

            if ($user->can('ticket.assign-self')) {
                return true;
            }

            return false;
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'agent')) {
            // Check if self-assignment is allowed
            if (config('support-tickets.ticket.allow_self_assignment', true)) {
                return true;
            }

            // Only admins can assign others
            return $this->hasRole($user, 'admin');
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canChangeStatus(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            if ($user->can('ticket.change-status-all')) {
                return true;
            }

            if ($user->can('ticket.change-status-assigned') && $this->isAssignedToUser($ticket, $user)) {
                return true;
            }

            return false;
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'agent') && $this->isAssignedToUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canManageTags(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            return $user->can('ticket.manage-tags');
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'agent')) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canAddComment(Model $user, Ticket $ticket): bool
    {
        if ($this->driver === 'spatie') {
            if ($user->can('ticket.add-comment')) {
                return true;
            }

            // Users with view access can typically comment
            return $this->canView($user, $ticket);
        }

        // Config-based permissions
        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'agent')) {
            return true;
        }

        if ($this->hasRole($user, 'user') && $this->isOwnedByUser($ticket, $user)) {
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function canViewAll(Model $user): bool
    {
        if ($this->driver === 'spatie') {
            return $user->can('ticket.view-all');
        }

        return $this->hasRole($user, 'admin');
    }

    /**
     * @inheritDoc
     */
    public function canManageAll(Model $user): bool
    {
        if ($this->driver === 'spatie') {
            return $user->can('ticket.update-all') && $user->can('ticket.assign-all');
        }

        return $this->hasRole($user, 'admin');
    }

    /**
     * Check if a user has a specific role (config-based).
     */
    protected function hasRole(Model $user, string $role): bool
    {
        // Check if user has a role method
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole($role);
        }

        // Check if user has a roles attribute
        if (property_exists($user, 'roles') || $user->hasAttribute('role')) {
            $userRole = $user->getAttribute('role');
            return $userRole === $role;
        }

        // Fallback: check config roles array for callback
        $rolesConfig = config('support-tickets.permissions.roles', []);

        if (isset($rolesConfig[$role])) {
            // If role exists in config, assume user has it for base implementation
            // Subclasses should override this method for actual role checking
            return true;
        }

        return false;
    }

    /**
     * Check a Spatie permission.
     */
    protected function checkSpatiePermission(Model $user, string $permission): bool
    {
        if (method_exists($user, 'can')) {
            return $user->can($permission);
        }

        return false;
    }

    /**
     * Check a config-based permission.
     *
     * @param array<string> $actions
     */
    protected function checkConfigPermission(Model $user, string $action, array $actions = []): bool
    {
        $roles = config('support-tickets.permissions.roles', []);

        foreach ($roles as $role => $permissions) {
            if ($this->hasRole($user, $role) && in_array($action, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if a ticket is assigned to a user.
     */
    protected function isAssignedToUser(Ticket $ticket, Model $user): bool
    {
        return $ticket->assigned_to_type === $user::class
            && $ticket->assigned_to_id === $user->getKey();
    }

    /**
     * Check if a ticket is owned by a user.
     */
    protected function isOwnedByUser(Ticket $ticket, Model $user): bool
    {
        return $ticket->user_type === $user::class
            && $ticket->user_id === $user->getKey();
    }
}
