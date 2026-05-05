<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Repositories;

use Aristonis\LaravelSupportTickets\Contracts\TicketRepositoryInterface;
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Exceptions\TicketNotFoundException;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Eloquent implementation of the ticket repository.
 */
class TicketRepository implements TicketRepositoryInterface
{
    /**
     * The ticket model instance.
     */
    protected Ticket $model;

    /**
     * Create a new ticket repository instance.
     */
    public function __construct()
    {
        $modelClass = config('support-tickets.models.ticket', Ticket::class);
        $this->model = new $modelClass();
    }

    /**
     * @inheritDoc
     */
    public function find(int $id, array $relations = []): ?Ticket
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
    public function findOrFail(int $id, array $relations = []): Ticket
    {
        $ticket = $this->find($id, $relations);

        if ($ticket === null) {
            throw TicketNotFoundException::withId($id);
        }

        return $ticket;
    }

    /**
     * @inheritDoc
     */
    public function create(array $data): Ticket
    {
        return DB::transaction(function () use ($data) {
            $ticket = $this->model->create($data);

            // Initialize tags if provided
            if (isset($data['tags']) && is_array($data['tags'])) {
                $ticket->tags()->sync($data['tags']);
            }

            return $ticket->fresh();
        });
    }

    /**
     * @inheritDoc
     */
    public function update(int $id, array $data): Ticket
    {
        return DB::transaction(function () use ($id, $data) {
            $ticket = $this->findOrFail($id);

            $ticket->update($data);

            // Handle tags if provided
            if (isset($data['tags']) && is_array($data['tags'])) {
                $ticket->tags()->sync($data['tags']);
            }

            return $ticket->fresh();
        });
    }

    /**
     * @inheritDoc
     */
    public function delete(int $id): bool
    {
        $ticket = $this->findOrFail($id);

        // Delete attachments if configured
        if (config('support-tickets.storage.delete_on_ticket_delete', true)) {
            $ticket->attachments->each->delete();
        }

        return $ticket->delete();
    }

    /**
     * @inheritDoc
     */
    public function findByUser(Model $user, array $filters = []): Collection
    {
        $query = $this->model->query()
            ->forUser($user);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * @inheritDoc
     */
    public function findAssignedToUser(Model $user, array $filters = []): Collection
    {
        $query = $this->model->query()
            ->assignedToUser($user);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * @inheritDoc
     */
    public function findByStatus(TicketStatus $status, array $filters = []): Collection
    {
        $query = $this->model->query()
            ->where('status', $status->value);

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
    public function countByStatus(): array
    {
        return [
            'open' => $this->model->where('status', TicketStatus::OPEN->value)->count(),
            'in_progress' => $this->model->where('status', TicketStatus::IN_PROGRESS->value)->count(),
            'pending' => $this->model->where('status', TicketStatus::PENDING->value)->count(),
            'resolved' => $this->model->where('status', TicketStatus::RESOLVED->value)->count(),
            'closed' => $this->model->where('status', TicketStatus::CLOSED->value)->count(),
            'total' => $this->model->count(),
        ];
    }

    /**
     * @inheritDoc
     */
    public function search(string $query, array $filters = []): Collection
    {
        $searchableFields = config('support-tickets.search.searchable_fields', ['subject', 'description']);
        $minLength = config('support-tickets.search.min_search_length', 3);

        if (strlen($query) < $minLength) {
            return new Collection();
        }

        $queryBuilder = $this->model->query();

        // Use full-text search if enabled
        if (config('support-tickets.search.use_full_text_search', false)) {
            $queryBuilder->whereFullText($searchableFields, $query);
        } else {
            // Use simple substring search
            $queryBuilder->where(function ($q) use ($query, $searchableFields) {
                foreach ($searchableFields as $field) {
                    $q->orWhere($field, 'like', "%{$query}%");
                }
            });
        }

        return $this->applyFilters($queryBuilder, $filters)->get();
    }

    /**
     * Apply filters to a query builder.
     *
     * @param \Illuminate\Database\Eloquent\Builder<Ticket> $query
     * @param array<string, mixed> $filters
     * @return \Illuminate\Database\Eloquent\Builder<Ticket>
     */
    protected function applyFilters($query, array $filters): $query
    {
        // Status filter
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Priority filter
        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        // Type filter
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Assigned filter
        if (isset($filters['assigned'])) {
            if ($filters['assigned']) {
                $query->whereNotNull('assigned_to_id');
            } else {
                $query->whereNull('assigned_to_id');
            }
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
            $direction = $filters['order_direction'] ?? 'desc';
            $query->orderBy($filters['order_by'], $direction);
        } else {
            // Default: order by priority then created_at
            $query->orderByPriority()->orderBy('created_at', 'desc');
        }

        // Trashed filter
        if (isset($filters['with_trashed']) && $filters['with_trashed']) {
            $query->withTrashed();
        }

        return $query;
    }
}
