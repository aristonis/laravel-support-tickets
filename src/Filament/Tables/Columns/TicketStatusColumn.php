<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Tables\Columns;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Filament\Tables\Columns\Column;

/**
 * Custom column for displaying ticket status with badge styling.
 */
class TicketStatusColumn extends Column
{
    /**
     * The column view.
     */
    protected string $view = 'filament-tables::columns.text-column';

    /**
     * Format the state for display.
     */
    public function formatState(mixed $state): string
    {
        if ($state instanceof TicketStatus) {
            return $state->label();
        }

        return ucfirst((string) $state);
    }

    /**
     * Get the color for the status badge.
     */
    public function getColor(mixed $state): ?string
    {
        if ($state instanceof TicketStatus) {
            return match ($state) {
                TicketStatus::OPEN => 'gray',
                TicketStatus::IN_PROGRESS => 'info',
                TicketStatus::PENDING => 'warning',
                TicketStatus::RESOLVED => 'success',
                TicketStatus::CLOSED => 'danger',
            };
        }

        return null;
    }

    /**
     * Get the icon for the status.
     */
    public function getIcon(mixed $state): ?string
    {
        if ($state instanceof TicketStatus) {
            return match ($state) {
                TicketStatus::OPEN => 'heroicon-o-inbox',
                TicketStatus::IN_PROGRESS => 'heroicon-o-wrench-screwdriver',
                TicketStatus::PENDING => 'heroicon-o-clock',
                TicketStatus::RESOLVED => 'heroicon-o-check-circle',
                TicketStatus::CLOSED => 'heroicon-o-archive-box',
            };
        }

        return null;
    }
}
