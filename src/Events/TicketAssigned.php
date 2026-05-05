<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Events;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a ticket is assigned.
 */
class TicketAssigned
{
    use Dispatchable, SerializesModels;

    /**
     * The assigned ticket.
     */
    public readonly Ticket $ticket;

    /**
     * The user the ticket was assigned to.
     */
    public readonly Model $assignee;

    /**
     * The user who made the assignment.
     */
    public readonly Model $assignedBy;

    /**
     * The reason for the assignment (if provided).
     */
    public readonly ?string $reason;

    /**
     * Create a new event instance.
     */
    public function __construct(
        Ticket $ticket,
        Model $assignee,
        Model $assignedBy,
        ?string $reason = null
    ) {
        $this->ticket = $ticket;
        $this->assignee = $assignee;
        $this->assignedBy = $assignedBy;
        $this->reason = $reason;
    }
}
