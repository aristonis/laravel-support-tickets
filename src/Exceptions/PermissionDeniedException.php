<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Exception thrown when a permission is denied.
 */
class PermissionDeniedException extends AccessDeniedHttpException
{
    /**
     * Create a new permission denied exception.
     *
     * @param string $action The action that was denied
     * @param string $resource The resource the action was attempted on
     * @param string $message The exception message
     */
    public function __construct(
        string $action = 'perform this action',
        string $resource = 'this resource',
        string $message = 'You do not have permission to perform this action'
    ) {
        parent::__construct("{$message}: {$action} on {$resource}");
    }

    /**
     * Create an exception for a specific ticket action.
     */
    public static function forTicket(string $action, int $ticketId): static
    {
        return new static(
            $action,
            "ticket #{$ticketId}",
            "You do not have permission to {$action} ticket #{$ticketId}"
        );
    }

    /**
     * Create an exception for ticket creation.
     */
    public static function forCreate(): static
    {
        return new static('create', 'ticket', 'You do not have permission to create tickets');
    }

    /**
     * Create an exception for ticket viewing.
     */
    public static function forView(int $ticketId): static
    {
        return self::forTicket('view', $ticketId);
    }

    /**
     * Create an exception for ticket updating.
     */
    public static function forUpdate(int $ticketId): static
    {
        return self::forTicket('update', $ticketId);
    }

    /**
     * Create an exception for ticket deletion.
     */
    public static function forDelete(int $ticketId): static
    {
        return self::forTicket('delete', $ticketId);
    }

    /**
     * Create an exception for ticket assignment.
     */
    public static function forAssign(int $ticketId): static
    {
        return self::forTicket('assign', $ticketId);
    }

    /**
     * Create an exception for status change.
     */
    public static function forStatusChange(int $ticketId): static
    {
        return self::forTicket('change status', $ticketId);
    }
}
