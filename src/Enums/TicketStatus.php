<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Enums;

enum TicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case PENDING = 'pending';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    /**
     * Check if the ticket is in an active state.
     */
    public function isActive(): bool
    {
        return in_array($this, [
            self::OPEN,
            self::IN_PROGRESS,
            self::PENDING,
        ], true);
    }

    /**
     * Check if the ticket is in a final state.
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::RESOLVED,
            self::CLOSED,
        ], true);
    }

    /**
     * Get the display label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Open',
            self::IN_PROGRESS => 'In Progress',
            self::PENDING => 'Pending',
            self::RESOLVED => 'Resolved',
            self::CLOSED => 'Closed',
        };
    }

    /**
     * Get the color associated with the status.
     */
    public function color(): string
    {
        return match ($this) {
            self::OPEN => 'gray',
            self::IN_PROGRESS => 'blue',
            self::PENDING => 'yellow',
            self::RESOLVED => 'green',
            self::CLOSED => 'red',
        };
    }
}
