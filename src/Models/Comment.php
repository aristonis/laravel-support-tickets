<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Models;

use Aristonis\LaravelSupportTickets\Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Comment model - Represents a comment on a ticket.
 *
 * @property-read int $id
 * @property int $ticket_id
 * @property int $user_id
 * @property string $user_type
 * @property string $content
 * @property bool $is_internal
 * @property bool $is_edited
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read Ticket $ticket
 * @property-read Model $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, TicketAttachment> $attachments
 */
class Comment extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'ticket_comments';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'ticket_id',
        'user_id',
        'user_type',
        'content',
        'is_internal',
        'is_edited',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_internal' => 'boolean',
        'is_edited' => 'boolean',
    ];

    /**
     * Get the factory for the model.
     */
    protected static function newFactory(): CommentFactory
    {
        return CommentFactory::new();
    }

    /**
     * Get the ticket this comment belongs to.
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(config('support-tickets.models.ticket', Ticket::class));
    }

    /**
     * Get the user who created the comment (polymorphic).
     */
    public function user(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'user_type', 'user_id');
    }

    /**
     * Get all attachments for this comment.
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(
            config('support-tickets.models.attachment', TicketAttachment::class),
            'attachable'
        );
    }

    /**
     * Check if the comment is internal (not visible to end users).
     */
    public function isInternal(): bool
    {
        return $this->is_internal;
    }

    /**
     * Check if the comment is public.
     */
    public function isPublic(): bool
    {
        return !$this->is_internal;
    }

    /**
     * Check if the comment has been edited.
     */
    public function isEdited(): bool
    {
        return $this->is_edited;
    }

    /**
     * Mark the comment as edited.
     */
    public function markAsEdited(): void
    {
        $this->update(['is_edited' => true]);
    }

    /**
     * Scope a query to only include internal comments.
     */
    public function scopeInternal($query): void
    {
        $query->where('is_internal', true);
    }

    /**
     * Scope a query to only include public comments.
     */
    public function scopePublic($query): void
    {
        $query->where('is_internal', false);
    }

    /**
     * Scope a query to only include comments for a specific ticket.
     */
    public function scopeForTicket($query, int $ticketId): void
    {
        $query->where('ticket_id', $ticketId);
    }

    /**
     * Scope a query to order by creation date (newest first).
     */
    public function scopeLatest($query): void
    {
        $query->orderBy('created_at', 'desc');
    }
}
