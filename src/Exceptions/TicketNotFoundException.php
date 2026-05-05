<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Exception thrown when a ticket is not found.
 */
class TicketNotFoundException extends NotFoundHttpException
{
    /**
     * Create a new ticket not found exception.
     *
     * @param int $ticketId The ID of the ticket that was not found
     * @param string $message The exception message
     */
    public function __construct(
        int $ticketId,
        string $message = 'Ticket not found'
    ) {
        parent::__construct("{$message}: {$ticketId}");
    }

    /**
     * Create an exception with a custom message.
     */
    public static function withId(int $ticketId): static
    {
        return new static($ticketId, 'Ticket not found');
    }

    /**
     * Create an exception for a ticket with a specific user.
     */
    public static function forUser(int $ticketId, mixed $user): static
    {
        $userId = is_object($user) && method_exists($user, 'getKey')
            ? $user->getKey()
            : $user;

        return new static($ticketId, "Ticket not found for user {$userId}");
    }
}
