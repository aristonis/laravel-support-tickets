<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Repositories;

use Aristonis\LaravelSupportTickets\Contracts\CommentRepositoryInterface;
use Aristonis\LaravelSupportTickets\Models\Comment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Eloquent implementation of the comment repository.
 */
class CommentRepository implements CommentRepositoryInterface
{
    /**
     * The comment model instance.
     */
    protected Comment $model;

    /**
     * Create a new comment repository instance.
     */
    public function __construct()
    {
        $modelClass = config('support-tickets.models.comment', Comment::class);
        $this->model = new $modelClass();
    }

    /**
     * @inheritDoc
     */
    public function find(int $id, array $relations = []): ?Comment
    {
        $query = $this->model->query();

        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->find($id);
    }

    /**
     * @inheritDoc
     */
    public function findOrFail(int $id, array $relations = []): Comment
    {
        $query = $this->model->query();

        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->findOrFail($id);
    }

    /**
     * @inheritDoc
     */
    public function create(array $data): Comment
    {
        return DB::transaction(function () use ($data) {
            $comment = $this->model->create($data);

            // Handle attachments if provided
            if (isset($data['attachments']) && is_array($data['attachments'])) {
                foreach ($data['attachments'] as $attachmentData) {
                    $comment->attachments()->create($attachmentData);
                }
            }

            return $comment->fresh(['attachments']);
        });
    }

    /**
     * @inheritDoc
     */
    public function update(int $id, array $data): Comment
    {
        return DB::transaction(function () use ($id, $data) {
            $comment = $this->findOrFail($id);

            // Mark as edited if content is being updated
            if (isset($data['content']) && $data['content'] !== $comment->content) {
                $data['is_edited'] = true;
            }

            $comment->update($data);

            return $comment->fresh();
        });
    }

    /**
     * @inheritDoc
     */
    public function delete(int $id): bool
    {
        $comment = $this->findOrFail($id);

        // Delete associated attachments
        $comment->attachments->each->delete();

        return $comment->delete();
    }

    /**
     * @inheritDoc
     */
    public function findByTicket(int $ticketId, array $filters = []): Collection
    {
        $query = $this->model->query()
            ->where('ticket_id', $ticketId);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * @inheritDoc
     */
    public function findByUser(string $userType, int $userId, array $filters = []): Collection
    {
        $query = $this->model->query()
            ->where('user_type', $userType)
            ->where('user_id', $userId);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * @inheritDoc
     */
    public function paginate(array $filters = [], int $perPage = 15)
    {
        $query = $this->model->query();

        return $this->applyFilters($query, $filters)->paginate($perPage);
    }

    /**
     * @inheritDoc
     */
    public function countByTicket(int $ticketId): int
    {
        return $this->model->where('ticket_id', $ticketId)->count();
    }

    /**
     * @inheritDoc
     */
    public function getInternalByTicket(int $ticketId): Collection
    {
        return $this->model->where('ticket_id', $ticketId)
            ->where('is_internal', true)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * @inheritDoc
     */
    public function getPublicByTicket(int $ticketId): Collection
    {
        return $this->model->where('ticket_id', $ticketId)
            ->where('is_internal', false)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Apply filters to a query builder.
     *
     * @param \Illuminate\Database\Eloquent\Builder<Comment> $query
     * @param array<string, mixed> $filters
     * @return \Illuminate\Database\Eloquent\Builder<Comment>
     */
    protected function applyFilters($query, array $filters): $query
    {
        // Internal/Public filter
        if (isset($filters['is_internal'])) {
            $query->where('is_internal', $filters['is_internal']);
        }

        // Date range filters
        if (isset($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        // Order by
        if (isset($filters['order_by'])) {
            $direction = $filters['order_direction'] ?? 'asc';
            $query->orderBy($filters['order_by'], $direction);
        } else {
            // Default: order by creation date (oldest first for comments)
            $query->orderBy('created_at', 'asc');
        }

        // Trashed filter
        if (isset($filters['with_trashed']) && $filters['with_trashed']) {
            $query->withTrashed();
        }

        // Include attachments
        if (isset($filters['with_attachments']) && $filters['with_attachments']) {
            $query->with('attachments');
        }

        return $query;
    }
}
