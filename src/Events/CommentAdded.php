<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Events;

use Aristonis\LaravelSupportTickets\Models\Comment;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a comment is added to a ticket.
 */
class CommentAdded
{
    use Dispatchable, SerializesModels;

    /**
     * The added comment.
     */
    public readonly Comment $comment;

    /**
     * The ticket the comment was added to.
     */
    public readonly Ticket $ticket;

    /**
     * The user who added the comment.
     */
    public readonly Model $user;

    /**
     * Create a new event instance.
     */
    public function __construct(Comment $comment, Ticket $ticket, Model $user)
    {
        $this->comment = $comment;
        $this->ticket = $ticket;
        $this->user = $user;
    }
}
