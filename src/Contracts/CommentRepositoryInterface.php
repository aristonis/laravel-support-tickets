<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Aristonis\LaravelSupportTickets\Models\Comment;
use Illuminate\Database\Eloquent\Collection;

/**
 * Interface for comment repository operations.
 */
interface CommentRepositoryInterface
{
    /**
     * Find a comment by ID.
     *
     * @param int $id The comment ID
     * @param array $relations Relations to eager load
     */
    public function find(int $id, array $relations = []): ?Comment;

    /**
     * Find a comment by ID or throw an exception.
     *
     * @param int $id The comment ID
     * @param array $relations Relations to eager load
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findOrFail(int $id, array $relations = []): Comment;

    /**
     * Create a new comment.
     *
     * @param array<string, mixed> $data The comment data
     */
    public function create(array $data): Comment;

    /**
     * Update an existing comment.
     *
     * @param int $id The comment ID
     * @param array<string, mixed> $data The update data
     */
    public function update(int $id, array $data): Comment;

    /**
     * Delete a comment.
     *
     * @param int $id The comment ID
     */
    public function delete(int $id): bool;

    /**
     * Find all comments for a specific ticket.
     *
     * @param int $ticketId The ticket ID
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Comment>
     */
    public function findByTicket(int $ticketId, array $filters = []): Collection;

    /**
     * Find all comments by a specific user.
     *
     * @param string $userType The user model class
     * @param int $userId The user ID
     * @param array<string, mixed> $filters Query filters
     * @return Collection<int, Comment>
     */
    public function findByUser(string $userType, int $userId, array $filters = []): Collection;

    /**
     * Get all comments with pagination support.
     *
     * @param array<string, mixed> $filters Query filters
     * @param int $perPage Items per page
     */
    public function paginate(array $filters = [], int $perPage = 15);

    /**
     * Count comments for a specific ticket.
     *
     * @param int $ticketId The ticket ID
     */
    public function countByTicket(int $ticketId): int;

    /**
     * Get internal comments for a ticket.
     *
     * @param int $ticketId The ticket ID
     * @return Collection<int, Comment>
     */
    public function getInternalByTicket(int $ticketId): Collection;

    /**
     * Get public comments for a ticket.
     *
     * @param int $ticketId The ticket ID
     * @return Collection<int, Comment>
     */
    public function getPublicByTicket(int $ticketId): Collection;
}
