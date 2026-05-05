<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Services;

use Aristonis\LaravelSupportTickets\Contracts\TicketServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\TicketRepositoryInterface;
use Aristonis\LaravelSupportTickets\Contracts\PermissionServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\UserServiceInterface;
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Aristonis\LaravelSupportTickets\Enums\TicketType;
use Aristonis\LaravelSupportTickets\Events\TicketCreated;
use Aristonis\LaravelSupportTickets\Events\TicketUpdated;
use Aristonis\LaravelSupportTickets\Events\TicketStatusChanged;
use Aristonis\LaravelSupportTickets\Events\TicketAssigned;
use Aristonis\LaravelSupportTickets\Exceptions\PermissionDeniedException;
use Aristonis\LaravelSupportTickets\Exceptions\TicketNotFoundException;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Main ticket service implementing business logic.
 */
class TicketService implements TicketServiceInterface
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
     * Create a new ticket service instance.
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
    public function create(array $data, Model $user): Ticket
    {
        // Check permission
        if (!$this->permissionService->canCreate($user)) {
            throw PermissionDeniedException::forCreate();
        }

        // Validate user model
        $this->userService->validateUserModel($user);

        // Prepare data
        $data['user_id'] = $user->getKey();
        $data['user_type'] = $user::class;

        // Set defaults
        $data['status'] ??= config('support-tickets.ticket.default_status', 'open');
        $data['priority'] ??= config('support-tickets.ticket.default_priority', 'normal');
        $data['type'] ??= config('support-tickets.ticket.default_type', 'question');

        // Create ticket
        $ticket = $this->ticketRepository->create($data);

        // Fire event
        event(new TicketCreated($ticket, $user));

        return $ticket;
    }

    /**
     * @inheritDoc
     */
    public function update(int $id, array $data, ?Model $user = null): Ticket
    {
        // Get current user if not provided
        if ($user === null) {
            $user = $this->userService->requireCurrentUser();
        }

        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($id);

        // Check permission
        if (!$this->permissionService->canUpdate($user, $ticket)) {
            throw PermissionDeniedException::forUpdate($id);
        }

        // Remove protected fields from update
        unset($data['user_id'], $data['user_type'], $data['id']);

        // Prevent status change through update (use changeStatus instead)
        if (isset($data['status'])) {
            unset($data['status']);
        }

        // Update ticket
        $oldTicket = $ticket->replicate();
        $ticket = $this->ticketRepository->update($id, $data);

        // Fire event
        event(new TicketUpdated($ticket, $user, $oldTicket->getChanges()));

        return $ticket;
    }

    /**
     * @inheritDoc
     */
    public function delete(int $id, ?Model $user = null): bool
    {
        // Get current user if not provided
        if ($user === null) {
            $user = $this->userService->requireCurrentUser();
        }

        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($id);

        // Check permission
        if (!$this->permissionService->canDelete($user, $ticket)) {
            throw PermissionDeniedException::forDelete($id);
        }

        // Delete ticket
        return $this->ticketRepository->delete($id);
    }

    /**
     * @inheritDoc
     */
    public function find(int $id, array $relations = []): ?Ticket
    {
        return $this->ticketRepository->find($id, $relations);
    }

    /**
     * @inheritDoc
     */
    public function findByUser(Model $user, array $filters = []): Collection
    {
        return $this->ticketRepository->findByUser($user, $filters);
    }

    /**
     * @inheritDoc
     */
    public function changeStatus(int $id, TicketStatus $status, ?Model $user = null): Ticket
    {
        // Get current user if not provided
        if ($user === null) {
            $user = $this->userService->requireCurrentUser();
        }

        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($id);

        // Check permission
        if (!$this->permissionService->canChangeStatus($user, $ticket)) {
            throw PermissionDeniedException::forStatusChange($id);
        }

        // Check if reopening is allowed
        if ($ticket->status->isFinal() && !config('support-tickets.ticket.allow_reopening', false)) {
            throw new \RuntimeException('Cannot change status of a closed/resolved ticket. Reopening is disabled.');
        }

        // Store old status
        $oldStatus = $ticket->status;

        // Update status
        $updateData = ['status' => $status];

        // Set resolved/closed timestamps
        if ($status === TicketStatus::RESOLVED) {
            $updateData['resolved_at'] = now();
        } elseif ($status === TicketStatus::CLOSED) {
            $updateData['closed_at'] = now();
        }

        $ticket = $this->ticketRepository->update($id, $updateData);

        // Fire event
        event(new TicketStatusChanged($ticket, $user, $oldStatus, $status));

        return $ticket;
    }

    /**
     * @inheritDoc
     */
    public function assign(int $id, Model $assignee, Model $assignedBy, ?string $reason = null): TicketAssignment
    {
        // Validate user models
        $this->userService->validateUserModel($assignee);
        $this->userService->validateUserModel($assignedBy);

        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($id);

        // Check permission
        if (!$this->permissionService->canAssign($assignedBy, $ticket)) {
            throw PermissionDeniedException::forAssign($id);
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
    public function unassign(int $id, Model $user): bool
    {
        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($id);

        // Check if ticket is assigned
        if (!$ticket->isAssigned()) {
            return false;
        }

        // Check permission
        if (!$this->permissionService->canAssign($user, $ticket)) {
            throw PermissionDeniedException::forAssign($id);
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
    public function getStatistics(): array
    {
        $counts = $this->ticketRepository->countByStatus();

        return [
            'total' => $counts['total'],
            'open' => $counts['open'],
            'in_progress' => $counts['in_progress'],
            'pending' => $counts['pending'],
            'resolved' => $counts['resolved'],
            'closed' => $counts['closed'],
            'unassigned' => $this->ticketRepository->findByStatus(TicketStatus::OPEN, ['assigned' => false])->count(),
            'high_priority' => $this->ticketRepository->search('', ['priority' => TicketPriority::HIGH->value])->count()
                + $this->ticketRepository->search('', ['priority' => TicketPriority::URGENT->value])->count(),
        ];
    }

    /**
     * @inheritDoc
     */
    public function search(string $query, array $filters = []): Collection
    {
        return $this->ticketRepository->search($query, $filters);
    }

    /**
     * Get a ticket by its formatted ID (e.g., TKT-00001).
     */
    public function findByFormattedId(string $formattedId): ?Ticket
    {
        $prefix = config('support-tickets.ticket.id_prefix', 'TKT-');
        $padding = config('support-tickets.ticket.id_padding', 5);

        // Remove prefix and convert to integer
        $idString = str_replace($prefix, '', $formattedId);
        $id = (int) ltrim($idString, '0');

        if ($id === 0) {
            return null;
        }

        return $this->find($id);
    }

    /**
     * Get tickets with their related models.
     *
     * @param array<string> $relations Relations to eager load
     * @return Collection<int, Ticket>
     */
    public function getWithRelations(array $relations = ['user', 'assignedTo', 'comments', 'tags']): Collection
    {
        return $this->ticketRepository->find(1, $relations) !== null
            ? $this->ticketRepository->paginate([], 15)->getCollection()
            : new Collection();
    }
}
