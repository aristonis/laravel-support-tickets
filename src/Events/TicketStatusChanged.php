<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Events;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a ticket's status changes.
 */
class TicketStatusChanged
{
    use Dispatchable, SerializesModels;

    /**
     * The ticket with the changed status.
     */
    public readonly Ticket $ticket;

    /**
     * The user who changed the status.
     */
    public readonly Model $user;

    /**
     * The old status.
     */
    public readonly TicketStatus $oldStatus;

    /**
     * The new status.
     */
    public readonly TicketStatus $newStatus;

    /**
     * Create a new event instance.
     */
    public function __construct(
        Ticket $ticket,
        Model $user,
        TicketStatus $oldStatus,
        TicketStatus $newStatus
    ) {
        $this->ticket = $ticket;
        $this->user = $user;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }
}
