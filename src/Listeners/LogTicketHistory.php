<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Listeners;

use Aristonis\LaravelSupportTickets\Events\TicketCreated;
use Aristonis\LaravelSupportTickets\Events\TicketUpdated;
use Aristonis\LaravelSupportTickets\Events\TicketAssigned;
use Aristonis\LaravelSupportTickets\Events\TicketStatusChanged;
use Aristonis\LaravelSupportTickets\Events\CommentAdded;
use Aristonis\LaravelSupportTickets\Events\AttachmentUploaded;
use Aristonis\LaravelSupportTickets\Models\TicketHistory;

/**
 * Listener that logs ticket history for all ticket events.
 */
class LogTicketHistory
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the ticket created event.
     */
    public function handleTicketCreated(TicketCreated $event): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $event->ticket->id,
            'user_id' => $event->user->getKey(),
            'user_type' => $event->user::class,
            'event_type' => 'created',
            'description' => 'Ticket created',
            'new_values' => [
                'subject' => $event->ticket->subject,
                'status' => $event->ticket->status->value,
                'priority' => $event->ticket->priority->value,
                'type' => $event->ticket->type->value,
            ],
        ]);
    }

    /**
     * Handle the ticket updated event.
     */
    public function handleTicketUpdated(TicketUpdated $event): void
    {
        if (!$this->shouldLogHistory() || empty($event->changes)) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $event->ticket->id,
            'user_id' => $event->user->getKey(),
            'user_type' => $event->user::class,
            'event_type' => 'updated',
            'description' => 'Ticket updated',
            'old_values' => $event->changes,
            'new_values' => $event->ticket->only(array_keys($event->changes)),
        ]);
    }

    /**
     * Handle the ticket assigned event.
     */
    public function handleTicketAssigned(TicketAssigned $event): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $event->ticket->id,
            'user_id' => $event->assignedBy->getKey(),
            'user_type' => $event->assignedBy::class,
            'event_type' => 'assigned',
            'description' => sprintf(
                'Ticket assigned to %s by %s%s',
                $this->getUserName($event->assignee),
                $this->getUserName($event->assignedBy),
                $event->reason ? " (Reason: {$event->reason})" : ''
            ),
            'new_values' => [
                'assignee_id' => $event->assignee->getKey(),
                'assignee_type' => $event->assignee::class,
            ],
        ]);
    }

    /**
     * Handle the ticket status changed event.
     */
    public function handleTicketStatusChanged(TicketStatusChanged $event): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $event->ticket->id,
            'user_id' => $event->user->getKey(),
            'user_type' => $event->user::class,
            'event_type' => 'status_changed',
            'description' => sprintf(
                'Status changed from %s to %s',
                $event->oldStatus->label(),
                $event->newStatus->label()
            ),
            'old_values' => ['status' => $event->oldStatus->value],
            'new_values' => ['status' => $event->newStatus->value],
        ]);
    }

    /**
     * Handle the comment added event.
     */
    public function handleCommentAdded(CommentAdded $event): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $event->ticket->id,
            'user_id' => $event->user->getKey(),
            'user_type' => $event->user::class,
            'event_type' => 'comment_added',
            'description' => sprintf(
                'Comment added%s',
                $event->comment->is_internal ? ' (Internal)' : ''
            ),
            'new_values' => [
                'comment_id' => $event->comment->id,
                'is_internal' => $event->comment->is_internal,
            ],
        ]);
    }

    /**
     * Handle the attachment uploaded event.
     */
    public function handleAttachmentUploaded(AttachmentUploaded $event): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $event->ticket->id,
            'user_id' => $event->user->getKey(),
            'user_type' => $event->user::class,
            'event_type' => 'attachment_uploaded',
            'description' => sprintf(
                'Attachment uploaded: %s',
                $event->attachment->original_name
            ),
            'new_values' => [
                'attachment_id' => $event->attachment->id,
                'file_name' => $event->attachment->original_name,
                'mime_type' => $event->attachment->mime_type,
            ],
        ]);
    }

    /**
     * Check if history logging is enabled.
     */
    protected function shouldLogHistory(): bool
    {
        return config('support-tickets.events.log_history', true);
    }

    /**
     * Get a human-readable name for a user.
     */
    protected function getUserName(object $user): string
    {
        if (method_exists($user, 'getNameAttribute')) {
            return $user->name;
        }

        if (method_exists($user, 'getAttribute')) {
            return $user->getAttribute('name') ?? $user::class . ' #' . $user->getKey();
        }

        return $user::class . ' #' . $user->getKey();
    }
}
