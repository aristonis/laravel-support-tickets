<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Models;

use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Enums\TicketType;
use Aristonis\LaravelSupportTickets\Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ticket model - The main ticket entity.
 *
 * @property-read int $id
 * @property int $user_id
 * @property string $user_type
 * @property string $subject
 * @property string $description
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property TicketType $type
 * @property int|null $assigned_to_id
 * @property string|null $assigned_to_type
 * @property string|null $tags
 * @property \Illuminate\Support\Carbon|null $resolved_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 * @property \Illuminate\Support\Carbon|null $first_response_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read Model $user
 * @property-read Model|null $assignedTo
 * @property-read Collection<int, Comment> $comments
 * @property-read Collection<int, TicketAssignment> $assignments
 * @property-read Collection<int, TicketTag> $tags
 * @property-read Collection<int, TicketAttachment> $attachments
 * @property-read Collection<int, TicketHistory> $histories
 */
class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'tickets';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'user_type',
        'subject',
        'description',
        'status',
        'priority',
        'type',
        'assigned_to_id',
        'assigned_to_type',
        'tags',
        'resolved_at',
        'closed_at',
        'first_response_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'status' => TicketStatus::class,
        'priority' => TicketPriority::class,
        'type' => TicketType::class,
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'first_response_at' => 'datetime',
    ];

    /**
     * Get the factory for the model.
     */
    protected static function newFactory(): TicketFactory
    {
        return TicketFactory::new();
    }

    /**
     * Get the user/owner of the ticket (polymorphic).
     */
    public function user(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'user_type', 'user_id');
    }

    /**
     * Get the assignee of the ticket (polymorphic).
     */
    public function assignedTo(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'assigned_to_type', 'assigned_to_id');
    }

    /**
     * Get all comments for the ticket.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(config('support-tickets.models.comment', Comment::class));
    }

    /**
     * Get all assignments for the ticket.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(config('support-tickets.models.assignment', TicketAssignment::class));
    }

    /**
     * Get all tags for the ticket.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            config('support-tickets.models.tag', TicketTag::class),
            'ticket_taggable',
            'ticket_id',
            'ticket_tag_id'
        )->withTimestamps();
    }

    /**
     * Get all attachments for the ticket.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(
            config('support-tickets.models.attachment', TicketAttachment::class),
            'attachable'
        );
    }

    /**
     * Get all history records for the ticket.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(config('support-tickets.models.history', TicketHistory::class));
    }

    /**
     * Get the latest assignment for the ticket.
     */
    public function latestAssignment(): HasOne
    {
        return $this->hasOne(
            config('support-tickets.models.assignment', TicketAssignment::class)
        )->latest();
    }

    /**
     * Get the latest comment for the ticket.
     */
    public function latestComment(): HasOne
    {
        return $this->hasOne(config('support-tickets.models.comment', Comment::class))->latest();
    }

    /**
     * Check if the ticket is open.
     */
    public function isOpen(): bool
    {
        return $this->status === TicketStatus::OPEN;
    }

    /**
     * Check if the ticket is in progress.
     */
    public function isInProgress(): bool
    {
        return $this->status === TicketStatus::IN_PROGRESS;
    }

    /**
     * Check if the ticket is pending.
     */
    public function isPending(): bool
    {
        return $this->status === TicketStatus::PENDING;
    }

    /**
     * Check if the ticket is resolved.
     */
    public function isResolved(): bool
    {
        return $this->status === TicketStatus::RESOLVED;
    }

    /**
     * Check if the ticket is closed.
     */
    public function isClosed(): bool
    {
        return $this->status === TicketStatus::CLOSED;
    }

    /**
     * Check if the ticket is active (not resolved or closed).
     */
    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /**
     * Check if the ticket has been assigned.
     */
    public function isAssigned(): bool
    {
        return $this->assigned_to_id !== null && $this->assigned_to_type !== null;
    }

    /**
     * Check if the ticket is high priority.
     */
    public function isHighPriority(): bool
    {
        return $this->priority->isHighPriority();
    }

    /**
     * Mark the ticket as resolved.
     */
    public function markAsResolved(): void
    {
        $this->update([
            'status' => TicketStatus::RESOLVED,
            'resolved_at' => now(),
        ]);
    }

    /**
     * Mark the ticket as closed.
     */
    public function markAsClosed(): void
    {
        $this->update([
            'status' => TicketStatus::CLOSED,
            'closed_at' => now(),
        ]);
    }

    /**
     * Mark the ticket as having received its first response.
     */
    public function markFirstResponse(): void
    {
        if ($this->first_response_at === null) {
            $this->update(['first_response_at' => now()]);
        }
    }

    /**
     * Get the ticket ID with prefix.
     */
    public function getFormattedIdAttribute(): string
    {
        $prefix = config('support-tickets.ticket.id_prefix', 'TKT-');
        $padding = config('support-tickets.ticket.id_padding', 5);

        return $prefix . str_pad((string) $this->id, $padding, '0', STR_PAD_LEFT);
    }

    /**
     * Scope a query to only include tickets for a specific user.
     */
    public function scopeForUser($query, Model $user): void
    {
        $query->where('user_type', $user::class)
            ->where('user_id', $user->getKey());
    }

    /**
     * Scope a query to only include tickets assigned to a specific user.
     */
    public function scopeAssignedToUser($query, Model $user): void
    {
        $query->where('assigned_to_type', $user::class)
            ->where('assigned_to_id', $user->getKey());
    }

    /**
     * Scope a query to only include open tickets.
     */
    public function scopeOpen($query): void
    {
        $query->where('status', TicketStatus::OPEN);
    }

    /**
     * Scope a query to only include active tickets.
     */
    public function scopeActive($query): void
    {
        $query->whereIn('status', [
            TicketStatus::OPEN,
            TicketStatus::IN_PROGRESS,
            TicketStatus::PENDING,
        ]);
    }

    /**
     * Scope a query to only include resolved tickets.
     */
    public function scopeResolved($query): void
    {
        $query->where('status', TicketStatus::RESOLVED);
    }

    /**
     * Scope a query to only include closed tickets.
     */
    public function scopeClosed($query): void
    {
        $query->where('status', TicketStatus::CLOSED);
    }

    /**
     * Scope a query to only include high priority tickets.
     */
    public function scopeHighPriority($query): void
    {
        $query->whereIn('priority', [
            TicketPriority::HIGH,
            TicketPriority::URGENT,
        ]);
    }

    /**
     * Scope a query to order by priority (highest first).
     */
    public function scopeOrderByPriority($query): void
    {
        $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')");
    }
}
