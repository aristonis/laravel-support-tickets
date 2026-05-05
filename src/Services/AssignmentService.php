<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Services;

use Aristonis\LaravelSupportTickets\Contracts\AssignmentServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\TicketRepositoryInterface;
use Aristonis\LaravelSupportTickets\Contracts\PermissionServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\UserServiceInterface;
use Aristonis\LaravelSupportTickets\Events\TicketAssigned;
use Aristonis\LaravelSupportTickets\Exceptions\PermissionDeniedException;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Assignment service implementing business logic.
 */
class AssignmentService implements AssignmentServiceInterface
{
    /**
     * The ticket repository.
     */
    protected TicketRepositoryInterface $ticketRepository;

    /**
     * The permission service.
     */
    protected PermissionServiceInterface $permissionService;

    /**
     * The user service.
     */
    protected UserServiceInterface $userService;

    /**
     * Create a new assignment service instance.
     */
    public function __construct(
        TicketRepositoryInterface $ticketRepository,
        PermissionServiceInterface $permissionService,
        UserServiceInterface $userService
    ) {
        $this->ticketRepository = $ticketRepository;
        $this->permissionService = $permissionService;
        $this->userService = $userService;
    }

    /**
     * @inheritDoc
     */
    public function assign(int $ticketId, Model $assignee, Model $assignedBy, ?string $reason = null): TicketAssignment
    {
        // Validate user models
        $this->userService->validateUserModel($assignee);
        $this->userService->validateUserModel($assignedBy);

        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($ticketId);

        // Check permission
        if (!$this->permissionService->canAssign($assignedBy, $ticket)) {
            throw PermissionDeniedException::forAssign($ticketId);
        }

        // Check self-assignment
        if ($assignee->is($assignedBy) && !config('support-tickets.ticket.allow_self_assignment', true)) {
            throw new \RuntimeException('Self-assignment is not allowed');
        }

        // Determine action type
        $action = 'assigned';
        if ($ticket->isAssigned()) {
            $action = 'reassigned';
        }

        // Create assignment record
        $assignment = DB::transaction(function () use ($ticket, $assignee, $assignedBy, $reason, $action) {
            $assignment = TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'assignee_id' => $assignee->getKey(),
                'assignee_type' => $assignee::class,
                'assigned_by_id' => $assignedBy->getKey(),
                'assigned_by_type' => $assignedBy::class,
                'reason' => $reason,
                'action' => $action,
            ]);

            // Update ticket
            $ticket->update([
                'assigned_to_id' => $assignee->getKey(),
                'assigned_to_type' => $assignee::class,
            ]);

            return $assignment;
        });

        // Fire event
        event(new TicketAssigned($ticket, $assignee, $assignedBy, $reason));

        return $assignment;
    }

    /**
     * @inheritDoc
     */
    public function unassign(int $ticketId, Model $user): bool
    {
        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($ticketId);

        // Check if ticket is assigned
        if (!$ticket->isAssigned()) {
            return false;
        }

        // Check permission
        if (!$this->permissionService->canAssign($user, $ticket)) {
            throw PermissionDeniedException::forAssign($ticketId);
        }

        // Create unassignment record
        DB::transaction(function () use ($ticket, $user) {
            TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'assignee_id' => $ticket->assigned_to_id,
                'assignee_type' => $ticket->assigned_to_type,
                'assigned_by_id' => $user->getKey(),
                'assigned_by_type' => $user::class,
                'action' => 'unassigned',
            ]);

            // Update ticket
            $ticket->update([
                'assigned_to_id' => null,
                'assigned_to_type' => null,
            ]);
        });

        return true;
    }

    /**
     * @inheritDoc
     */
    public function reassign(int $ticketId, Model $newAssignee, Model $assignedBy, ?string $reason = null): TicketAssignment
    {
        // This is essentially the same as assign, but explicitly sets action to 'reassigned'
        return $this->assign($ticketId, $newAssignee, $assignedBy, $reason);
    }

    /**
     * @inheritDoc
     */
    public function getHistory(int $ticketId): Collection
    {
        return TicketAssignment::where('ticket_id', $ticketId)
            ->with(['assignee', 'assignedBy'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * @inheritDoc
     */
    public function isAssigned(int $ticketId): bool
    {
        $ticket = $this->ticketRepository->find($ticketId);

        return $ticket !== null && $ticket->isAssigned();
    }

    /**
     * @inheritDoc
     */
    public function getCurrentAssignee(int $ticketId): ?Model
    {
        $ticket = $this->ticketRepository->find($ticketId);

        if ($ticket === null || !$ticket->isAssigned()) {
            return null;
        }

        return $ticket->assignedTo;
    }

    /**
     * Get all tickets assigned to a user.
     *
     * @return Collection<int, Ticket>
     */
    public function getTicketsForUser(Model $user, array $filters = []): Collection
    {
        return $this->ticketRepository->findAssignedToUser($user, $filters);
    }

    /**
     * Get assignment statistics for a user.
     *
     * @return array<string, mixed>
     */
    public function getUserStatistics(Model $user): array
    {
        $assignedTickets = $this->ticketRepository->findAssignedToUser($user);

        return [
            'total_assigned' => $assignedTickets->count(),
            'open' => $assignedTickets->where('status', 'open')->count(),
            'in_progress' => $assignedTickets->where('status', 'in_progress')->count(),
            'pending' => $assignedTickets->where('status', 'pending')->count(),
            'resolved' => $assignedTickets->where('status', 'resolved')->count(),
            'closed' => $assignedTickets->where('status', 'closed')->count(),
        ];
    }
}
