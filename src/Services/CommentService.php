<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Services;

use Aristonis\LaravelSupportTickets\Contracts\CommentServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\CommentRepositoryInterface;
use Aristonis\LaravelSupportTickets\Contracts\PermissionServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\TicketRepositoryInterface;
use Aristonis\LaravelSupportTickets\Events\CommentAdded;
use Aristonis\LaravelSupportTickets\Events\AttachmentUploaded;
use Aristonis\LaravelSupportTickets\Exceptions\PermissionDeniedException;
use Aristonis\LaravelSupportTickets\Models\Comment;
use Aristonis\LaravelSupportTickets\Models\TicketAttachment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Comment service implementing business logic.
 */
class CommentService implements CommentServiceInterface
{
    /**
     * The comment repository.
     */
    protected CommentRepositoryInterface $commentRepository;

    /**
     * The permission service.
     */
    protected PermissionServiceInterface $permissionService;

    /**
     * The ticket repository.
     */
    protected TicketRepositoryInterface $ticketRepository;

    /**
     * Create a new comment service instance.
     */
    public function __construct(
        CommentRepositoryInterface $commentRepository,
        PermissionServiceInterface $permissionService,
        TicketRepositoryInterface $ticketRepository
    ) {
        $this->commentRepository = $commentRepository;
        $this->permissionService = $permissionService;
        $this->ticketRepository = $ticketRepository;
    }

    /**
     * @inheritDoc
     */
    public function create(int $ticketId, array $data, Model $user): Comment
    {
        // Get ticket
        $ticket = $this->ticketRepository->findOrFail($ticketId);

        // Check permission
        if (!$this->permissionService->canAddComment($user, $ticket)) {
            throw PermissionDeniedException::forTicket('add comment', $ticketId);
        }

        // Validate user model
        if (!($user instanceof Model) || $user->getKey() === null) {
            throw new \InvalidArgumentException('Invalid user model');
        }

        // Prepare data
        $data['ticket_id'] = $ticketId;
        $data['user_id'] = $user->getKey();
        $data['user_type'] = $user::class;

        // Set default for is_internal
        $data['is_internal'] ??= false;

        // Create comment
        $comment = $this->commentRepository->create($data);

        // Mark ticket as having first response
        $ticket->markFirstResponse();

        // Fire event
        event(new CommentAdded($comment, $ticket, $user));

        return $comment;
    }

    /**
     * @inheritDoc
     */
    public function update(int $id, array $data, ?Model $user = null): Comment
    {
        // Get comment
        $comment = $this->commentRepository->findOrFail($id);

        // Get ticket
        $ticket = $comment->ticket;

        // Get current user if not provided
        if ($user === null) {
            throw new \InvalidArgumentException('User is required to update a comment');
        }

        // Check permission - only comment author or users with update permission can edit
        $isAuthor = $comment->user_type === $user::class && $comment->user_id === $user->getKey();

        if (!$isAuthor && !$this->permissionService->canUpdate($user, $ticket)) {
            throw PermissionDeniedException::forTicket('update comment', $id);
        }

        // Remove protected fields
        unset($data['ticket_id'], $data['user_id'], $data['user_type']);

        // Update comment
        return $this->commentRepository->update($id, $data);
    }

    /**
     * @inheritDoc
     */
    public function delete(int $id, ?Model $user = null): bool
    {
        // Get comment
        $comment = $this->commentRepository->findOrFail($id);

        // Get current user if not provided
        if ($user === null) {
            throw new \InvalidArgumentException('User is required to delete a comment');
        }

        // Check permission - only comment author or users with delete permission can delete
        $isAuthor = $comment->user_type === $user::class && $comment->user_id === $user->getKey();

        if (!$isAuthor && !$this->permissionService->canDelete($user, $comment->ticket)) {
            throw PermissionDeniedException::forTicket('delete comment', $id);
        }

        // Delete comment
        return $this->commentRepository->delete($id);
    }

    /**
     * @inheritDoc
     */
    public function findByTicket(int $ticketId, array $filters = []): Collection
    {
        // Check if we should include internal comments
        $currentUser = auth()->user();

        if ($currentUser instanceof Model) {
            $ticket = $this->ticketRepository->findOrFail($ticketId);

            // If user doesn't have permission to view all, filter out internal comments
            if (!$this->permissionService->canView($currentUser, $ticket)
                || !$this->permissionService->canManageAll($currentUser)) {
                $filters['is_internal'] = false;
            }
        }

        return $this->commentRepository->findByTicket($ticketId, $filters);
    }

    /**
     * @inheritDoc
     */
    public function addAttachment(int $commentId, array $fileData, Model $user): TicketAttachment
    {
        // Get comment
        $comment = $this->commentRepository->findOrFail($commentId);

        // Get ticket
        $ticket = $comment->ticket;

        // Check permission
        if (!$this->permissionService->canAddComment($user, $ticket)) {
            throw PermissionDeniedException::forTicket('add attachment', $commentId);
        }

        // Validate file data
        $this->validateFileData($fileData);

        // Check attachment limit
        $maxAttachments = config('support-tickets.ticket.max_attachments_per_comment', 5);
        if ($comment->attachments()->count() >= $maxAttachments) {
            throw new \RuntimeException("Maximum {$maxAttachments} attachments per comment reached");
        }

        // Create attachment
        $attachment = DB::transaction(function () use ($comment, $fileData, $user) {
            return $comment->attachments()->create([
                'attachable_id' => $comment->id,
                'attachable_type' => $comment::class,
                'file_name' => $fileData['file_name'],
                'original_name' => $fileData['original_name'],
                'mime_type' => $fileData['mime_type'],
                'file_size' => $fileData['file_size'],
                'disk' => $fileData['disk'] ?? config('support-tickets.storage.disk', 'public'),
                'path' => $fileData['path'],
                'uploaded_by_id' => $user->getKey(),
                'uploaded_by_type' => $user::class,
            ]);
        });

        // Fire event
        event(new AttachmentUploaded($attachment, $comment, $ticket, $user));

        return $attachment;
    }

    /**
     * @inheritDoc
     */
    public function getStatistics(int $ticketId): array
    {
        $totalComments = $this->commentRepository->countByTicket($ticketId);
        $internalComments = $this->commentRepository->getInternalByTicket($ticketId)->count();
        $publicComments = $this->commentRepository->getPublicByTicket($ticketId)->count();

        return [
            'total' => $totalComments,
            'internal' => $internalComments,
            'public' => $publicComments,
            'with_attachments' => $this->commentRepository->findByTicket($ticketId, ['with_attachments' => true])
                ->filter(fn (Comment $comment) => $comment->attachments->isNotEmpty())
                ->count(),
        ];
    }

    /**
     * Validate file data for attachment.
     *
     * @param array<string, mixed> $fileData
     */
    protected function validateFileData(array $fileData): void
    {
        // Required fields
        $requiredFields = ['file_name', 'original_name', 'mime_type', 'file_size', 'path'];
        foreach ($requiredFields as $field) {
            if (!isset($fileData[$field])) {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
        }

        // Validate file size
        $maxSizeMb = config('support-tickets.ticket.max_attachment_size_mb', 10);
        $maxSizeBytes = $maxSizeMb * 1024 * 1024;

        if ($fileData['file_size'] > $maxSizeBytes) {
            throw new \RuntimeException("File size exceeds maximum of {$maxSizeMb}MB");
        }

        // Validate MIME type
        $allowedTypes = config('support-tickets.ticket.allowed_attachment_types', []);
        if (!empty($allowedTypes) && !in_array($fileData['mime_type'], $allowedTypes, true)) {
            throw new \RuntimeException("File type {$fileData['mime_type']} is not allowed");
        }
    }
}
