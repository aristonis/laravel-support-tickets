<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Enums;

enum TicketType: string
{
    case QUESTION = 'question';
    case BUG = 'bug';
    case FEATURE = 'feature';
    case INCIDENT = 'incident';

    /**
     * Get the display label for the type.
     */
    public function label(): string
    {
        return match ($this) {
            self::QUESTION => 'Question',
            self::BUG => 'Bug',
            self::FEATURE => 'Feature Request',
            self::INCIDENT => 'Incident',
        };
    }

    /**
     * Get the icon associated with the type.
     */
    public function icon(): string
    {
        return match ($this) {
            self::QUESTION => '❓',
            self::BUG => '🐛',
            self::FEATURE => '✨',
            self::INCIDENT => '🚨',
        };
    }
}
