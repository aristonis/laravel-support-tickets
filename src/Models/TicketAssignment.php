<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * TicketAssignment model - Tracks assignment history for tickets.
 *
 * @property-read int $id
 * @property int $ticket_id
 * @property int $assignee_id
 * @property string $assignee_type
 * @property int $assigned_by_id
 * @property string $assigned_by_type
 * @property string|null $reason
 * @property string $action
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Ticket $ticket
 * @property-read Model $assignee
 * @property-read Model $assignedBy
 */
class TicketAssignment extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'ticket_assignments';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'ticket_id',
        'assignee_id',
        'assignee_type',
        'assigned_by_id',
        'assigned_by_type',
        'reason',
        'action',
    ];

    /**
     * Get the ticket this assignment is for.
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(config('support-tickets.models.ticket', Ticket::class));
    }

    /**
     * Get the assignee of the assignment (polymorphic).
     */
    public function assignee(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'assignee_type', 'assignee_id');
    }

    /**
     * Get the user who made the assignment (polymorphic).
     */
    public function assignedBy(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'assigned_by_type', 'assigned_by_id');
    }

    /**
     * Check if this is an assignment action.
     */
    public function isAssignment(): bool
    {
        return $this->action === 'assigned';
    }

    /**
     * Check if this is an unassignment action.
     */
    public function isUnassignment(): bool
    {
        return $this->action === 'unassigned';
    }

    /**
     * Check if this is a reassignment action.
     */
    public function isReassignment(): bool
    {
        return $this->action === 'reassigned';
    }

    /**
     * Scope a query to only include assignments for a specific ticket.
     */
    public function scopeForTicket($query, int $ticketId): void
    {
        $query->where('ticket_id', $ticketId);
    }

    /**
     * Scope a query to only include assignments by a specific user.
     */
    public function scopeByUser($query, Model $user): void
    {
        $query->where('assigned_by_type', $user::class)
            ->where('assigned_by_id', $user->getKey());
    }

    /**
     * Scope a query to order by creation date (newest first).
     */
    public function scopeLatest($query): void
    {
        $query->orderBy('created_at', 'desc');
    }
}
