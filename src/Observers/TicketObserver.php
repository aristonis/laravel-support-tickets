<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Observers;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Models\TicketHistory;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer that automatically logs ticket changes to history.
 */
class TicketObserver
{
    /**
     * Handle the Ticket "created" event.
     */
    public function created(Ticket $ticket): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        // Get the user who created the ticket
        $user = $this->getCreatingUser($ticket);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->getKey(),
            'user_type' => $user?::class,
            'event_type' => 'created',
            'description' => 'Ticket created',
            'new_values' => [
                'subject' => $ticket->subject,
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
                'type' => $ticket->type->value,
            ],
        ]);
    }

    /**
     * Handle the Ticket "updated" event.
     */
    public function updated(Ticket $ticket): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        $changes = $ticket->getChanges();

        // Skip if no changes or if this is only a touch update
        if (empty($changes)) {
            return;
        }

        // Don't log if only timestamps changed
        $significantChanges = array_diff_key($changes, [
            'updated_at' => true,
            'deleted_at' => true,
        ]);

        if (empty($significantChanges)) {
            return;
        }

        // Skip if this is a status change (handled by event)
        if (isset($changes['status']) && !isset($this->skipStatusInObserver())) {
            return;
        }

        $user = $this->getUpdatingUser($ticket);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->getKey(),
            'user_type' => $user?::class,
            'event_type' => 'updated',
            'description' => 'Ticket updated',
            'old_values' => $ticket->getOriginal(),
            'new_values' => $changes,
        ]);
    }

    /**
     * Handle the Ticket "deleted" event.
     */
    public function deleted(Ticket $ticket): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        $user = $this->getDeletingUser($ticket);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->getKey(),
            'user_type' => $user?::class,
            'event_type' => 'deleted',
            'description' => 'Ticket deleted',
            'old_values' => [
                'subject' => $ticket->subject,
                'status' => $ticket->status->value,
            ],
        ]);
    }

    /**
     * Handle the Ticket "restored" event.
     */
    public function restored(Ticket $ticket): void
    {
        if (!$this->shouldLogHistory()) {
            return;
        }

        $user = $this->getRestoringUser($ticket);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->getKey(),
            'user_type' => $user?::class,
            'event_type' => 'restored',
            'description' => 'Ticket restored from deletion',
            'new_values' => [
                'subject' => $ticket->subject,
                'status' => $ticket->status->value,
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
     * Get the user who is creating the ticket.
     *
     * This should be overridden or customized based on your application's
     * authentication context.
     */
    protected function getCreatingUser(Ticket $ticket): ?Model
    {
        // Try to get from auth
        if (function_exists('auth') && auth()->check()) {
            return auth()->user();
        }

        // Try to get from ticket relation
        return $ticket->user ?? null;
    }

    /**
     * Get the user who is updating the ticket.
     */
    protected function getUpdatingUser(Ticket $ticket): ?Model
    {
        if (function_exists('auth') && auth()->check()) {
            return auth()->user();
        }

        return null;
    }

    /**
     * Get the user who is deleting the ticket.
     */
    protected function getDeletingUser(Ticket $ticket): ?Model
    {
        if (function_exists('auth') && auth()->check()) {
            return auth()->user();
        }

        return null;
    }

    /**
     * Get the user who is restoring the ticket.
     */
    protected function getRestoringUser(Ticket $ticket): ?Model
    {
        if (function_exists('auth') && auth()->check()) {
            return auth()->user();
        }

        return null;
    }

    /**
     * Determine if status changes should be skipped in observer.
     *
     * Status changes are typically handled by the TicketStatusChanged event.
     */
    protected function skipStatusInObserver(): bool
    {
        return true;
    }
}
