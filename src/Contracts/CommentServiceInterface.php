<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Aristonis\LaravelSupportTickets\Models\Comment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface for comment service business logic.
 */
interface CommentServiceInterface
{
    /**
     * Create a new comment on a ticket.
     *
     * @param int $ticketId The ticket ID
     * @param array<string, mixed> $data The comment data
     * @param Model $user The user creating the comment
     */
    public function create(int $ticketId, array $data, Model $user): Comment;

    /**
     * Update an existing comment.
     *
     * @param int $id The comment ID
     * @param array<string, mixed> $data The update data
     * @param Model|null $user The user performing the update
     */
    public function update(int $id, array $data, ?Model $user = null): Comment;

    /**
     * Delete a comment.
     *
     * @param int $id The comment ID
     * @param Model|null $user The user performing the deletion
     */
    public function delete(int $id, ?Model $user = null): bool;

    /**
     * Find all comments for a ticket.
     *
     * @param int $ticketId The ticket ID
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Comment>
     */
    public function findByTicket(int $ticketId, array $filters = []): Collection;

    /**
     * Add an attachment to a comment.
     *
     * @param int $commentId The comment ID
     * @param array<string, mixed> $fileData The file data
     * @param Model $user The user uploading the attachment
     */
    public function addAttachment(int $commentId, array $fileData, Model $user): \Aristonis\LaravelSupportTickets\Models\TicketAttachment;

    /**
     * Get comment statistics for a ticket.
     *
     * @param int $ticketId The ticket ID
     * @return array<string, mixed>
     */
    public function getStatistics(int $ticketId): array;
}
