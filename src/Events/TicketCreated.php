<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Events;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a ticket is created.
 */
class TicketCreated
{
    use Dispatchable, SerializesModels;

    /**
     * The created ticket.
     */
    public readonly Ticket $ticket;

    /**
     * The user who created the ticket.
     */
    public readonly Model $user;

    /**
     * Create a new event instance.
     */
    public function __construct(Ticket $ticket, Model $user)
    {
        $this->ticket = $ticket;
        $this->user = $user;
    }
}
