<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * TicketHistory model - Audit log for ticket changes.
 *
 * @property-read int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string|null $user_type
 * @property string $event_type
 * @property string $description
 * @property array|null $old_values
 * @property array|null $new_values
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Ticket $ticket
 * @property-read Model|null $user
 */
class TicketHistory extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'ticket_histories';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'ticket_id',
        'user_id',
        'user_type',
        'event_type',
        'description',
        'old_values',
        'new_values',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Get the ticket this history record is for.
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(config('support-tickets.models.ticket', Ticket::class));
    }

    /**
     * Get the user who made the change (polymorphic).
     */
    public function user(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'user_type', 'user_id');
    }

    /**
     * Check if this is a creation event.
     */
    public function isCreation(): bool
    {
        return $this->event_type === 'created';
    }

    /**
     * Check if this is an update event.
     */
    public function isUpdate(): bool
    {
        return $this->event_type === 'updated';
    }

    /**
     * Check if this is a status change event.
     */
    public function isStatusChange(): bool
    {
        return $this->event_type === 'status_changed';
    }

    /**
     * Check if this is an assignment event.
     */
    public function isAssignment(): bool
    {
        return $this->event_type === 'assigned';
    }

    /**
     * Get a formatted description with values.
     */
    public function getFormattedDescriptionAttribute(): string
    {
        $description = $this->description;

        if ($this->old_values !== null && $this->new_values !== null) {
            $changes = [];
            foreach ($this->new_values as $key => $value) {
                $old = $this->old_values[$key] ?? 'null';
                $changes[] = "{$key}: {$old} → {$value}";
            }

            if (!empty($changes)) {
                $description .= ' (' . implode(', ', $changes) . ')';
            }
        }

        return $description;
    }

    /**
     * Scope a query to only include history for a specific ticket.
     */
    public function scopeForTicket($query, int $ticketId): void
    {
        $query->where('ticket_id', $ticketId);
    }

    /**
     * Scope a query to only include history by a specific user.
     */
    public function scopeByUser($query, Model $user): void
    {
        $query->where('user_type', $user::class)
            ->where('user_id', $user->getKey());
    }

    /**
     * Scope a query to only include a specific event type.
     */
    public function scopeEventType($query, string $eventType): void
    {
        $query->where('event_type', $eventType);
    }

    /**
     * Scope a query to order by creation date (newest first).
     */
    public function scopeLatest($query): void
    {
        $query->orderBy('created_at', 'desc');
    }
}
