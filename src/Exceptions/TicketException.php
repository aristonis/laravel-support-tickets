<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Exceptions;

use Exception;

/**
 * Base exception for all ticket-related exceptions.
 */
class TicketException extends Exception
{
    /**
     * Create a new ticket exception.
     *
     * @param string $message The exception message
     * @param int $code The exception code
     * @param Exception|null $previous The previous exception
     */
    public function __construct(
        string $message = 'A ticket error occurred',
        int $code = 0,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
