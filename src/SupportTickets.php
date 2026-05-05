<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets;

use Aristonis\LaravelSupportTickets\Contracts\TicketServiceInterface;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;

/**
 * Facade for the Support Tickets package.
 *
 * @method static Ticket create(array $data, Model $user)
 * @method static Ticket update(int $id, array $data, ?Model $user = null)
 * @method static bool delete(int $id, ?Model $user = null)
 * @method static Ticket|null find(int $id, array $relations = [])
 * @method static Collection findByUser(Model $user, array $filters = [])
 * @method static Ticket changeStatus(int $id, TicketStatus $status, ?Model $user = null)
 * @method static \Aristonis\LaravelSupportTickets\Models\TicketAssignment assign(int $id, Model $assignee, Model $assignedBy, ?string $reason = null)
 * @method static bool unassign(int $id, Model $user)
 * @method static array getStatistics()
 * @method static Collection search(string $query, array $filters = [])
 *
 * @see \Aristonis\LaravelSupportTickets\Services\TicketService
 */
class SupportTickets extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return TicketServiceInterface::class;
    }

    /**
     * Create a new ticket.
     *
     * @param array<string, mixed> $data
     */
    public static function createTicket(array $data, Model $user): Ticket
    {
        return static::create($data, $user);
    }

    /**
     * Find a ticket by ID.
     */
    public static function findTicket(int $id, array $relations = []): ?Ticket
    {
        return static::find($id, $relations);
    }

    /**
     * Get all tickets for a user.
     *
     * @return Collection<int, Ticket>
     */
    public static function getTicketsForUser(Model $user, array $filters = []): Collection
    {
        return static::findByUser($user, $filters);
    }

    /**
     * Change a ticket's status.
     */
    public static function changeTicketStatus(int $id, TicketStatus $status, ?Model $user = null): Ticket
    {
        return static::changeStatus($id, $status, $user);
    }

    /**
     * Assign a ticket to a user.
     */
    public static function assignTicket(int $id, Model $assignee, Model $assignedBy, ?string $reason = null): \Aristonis\LaravelSupportTickets\Models\TicketAssignment
    {
        return static::assign($id, $assignee, $assignedBy, $reason);
    }

    /**
     * Unassign a ticket.
     */
    public static function unassignTicket(int $id, Model $user): bool
    {
        return static::unassign($id, $user);
    }

    /**
     * Get ticket statistics.
     *
     * @return array<string, mixed>
     */
    public static function getTicketStatistics(): array
    {
        return static::getStatistics();
    }
}
