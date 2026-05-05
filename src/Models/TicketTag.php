<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * TicketTag model - Represents a tag that can be applied to tickets.
 *
 * @property-read int $id
 * @property string $name
 * @property string $slug
 * @property string $color
 * @property string|null $description
 * @property bool $is_system
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Ticket> $tickets
 */
class TicketTag extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'ticket_tags';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'slug',
        'color',
        'description',
        'is_system',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_system' => 'boolean',
    ];

    /**
     * Get all tickets with this tag.
     */
    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(
            config('support-tickets.models.ticket', Ticket::class),
            'ticket_taggable',
            'ticket_tag_id',
            'ticket_id'
        )->withTimestamps();
    }

    /**
     * Check if this is a system tag (not user-created).
     */
    public function isSystem(): bool
    {
        return $this->is_system;
    }

    /**
     * Get the color as a CSS value.
     */
    public function getCssColorAttribute(): string
    {
        return "background-color: {$this->color}; color: #ffffff;";
    }

    /**
     * Scope a query to only include system tags.
     */
    public function scopeSystem($query): void
    {
        $query->where('is_system', true);
    }

    /**
     * Scope a query to only include user-created tags.
     */
    public function scopeUserCreated($query): void
    {
        $query->where('is_system', false);
    }

    /**
     * Scope a query to search tags by name or slug.
     */
    public function scopeSearch($query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%");
        });
    }
}
