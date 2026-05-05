<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Events;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a ticket is updated.
 */
class TicketUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * The updated ticket.
     */
    public readonly Ticket $ticket;

    /**
     * The user who updated the ticket.
     */
    public readonly Model $user;

    /**
     * The changes made to the ticket.
     *
     * @var array<string, mixed>
     */
    public readonly array $changes;

    /**
     * Create a new event instance.
     *
     * @param array<string, mixed> $changes
     */
    public function __construct(Ticket $ticket, Model $user, array $changes = [])
    {
        $this->ticket = $ticket;
        $this->user = $user;
        $this->changes = $changes;
    }
}
