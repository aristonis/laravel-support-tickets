<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Events;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Models\TicketAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when an attachment is uploaded.
 */
class AttachmentUploaded
{
    use Dispatchable, SerializesModels;

    /**
     * The uploaded attachment.
     */
    public readonly TicketAttachment $attachment;

    /**
     * The attachable model (ticket or comment).
     */
    public readonly Model $attachable;

    /**
     * The ticket the attachment belongs to.
     */
    public readonly Ticket $ticket;

    /**
     * The user who uploaded the attachment.
     */
    public readonly Model $user;

    /**
     * Create a new event instance.
     */
    public function __construct(
        TicketAttachment $attachment,
        Model $attachable,
        Ticket $ticket,
        Model $user
    ) {
        $this->attachment = $attachment;
        $this->attachable = $attachable;
        $this->ticket = $ticket;
        $this->user = $user;
    }
}
