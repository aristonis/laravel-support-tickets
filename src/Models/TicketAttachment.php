<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * TicketAttachment model - Represents a file attachment on a ticket or comment.
 *
 * @property-read int $id
 * @property int $attachable_id
 * @property string $attachable_type
 * @property string $file_name
 * @property string $original_name
 * @property string $mime_type
 * @property int $file_size
 * @property string $disk
 * @property string $path
 * @property string|null $url
 * @property int $uploaded_by_id
 * @property string $uploaded_by_type
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Model $attachable
 * @property-read Model $uploadedBy
 */
class TicketAttachment extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'ticket_attachments';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'attachable_id',
        'attachable_type',
        'file_name',
        'original_name',
        'mime_type',
        'file_size',
        'disk',
        'path',
        'url',
        'uploaded_by_id',
        'uploaded_by_type',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'file_size' => 'integer',
    ];

    /**
     * Get the attachable model (ticket or comment).
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'attachable_type', 'attachable_id');
    }

    /**
     * Get the user who uploaded the attachment (polymorphic).
     */
    public function uploadedBy(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'uploaded_by_type', 'uploaded_by_id');
    }

    /**
     * Get the full URL to the attachment.
     */
    public function getFullUrlAttribute(): ?string
    {
        if ($this->url !== null) {
            return $this->url;
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    /**
     * Get the human-readable file size.
     */
    public function getHumanReadableSizeAttribute(): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $size = $this->file_size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }

    /**
     * Check if the attachment is an image.
     */
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Check if the attachment is a PDF.
     */
    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /**
     * Delete the physical file from storage.
     */
    public function deleteFile(): bool
    {
        if (Storage::disk($this->disk)->exists($this->path)) {
            return Storage::disk($this->disk)->delete($this->path);
        }

        return false;
    }

    /**
     * Scope a query to only include attachments for a specific attachable.
     */
    public function scopeForAttachable($query, string $type, int $id): void
    {
        $query->where('attachable_type', $type)
            ->where('attachable_id', $id);
    }

    /**
     * Scope a query to only include image attachments.
     */
    public function scopeImages($query): void
    {
        $query->where('mime_type', 'like', 'image/%');
    }

    /**
     * Scope a query to only include non-image attachments.
     */
    public function scopeDocuments($query): void
    {
        $query->where('mime_type', 'not like', 'image/%');
    }
}
