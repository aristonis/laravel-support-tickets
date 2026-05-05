<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Widgets;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Dashboard widget showing ticket statistics.
 */
class TicketStatsWidget extends BaseWidget
{
    /**
     * Get the stats for the widget.
     *
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $openCount = Ticket::where('status', TicketStatus::OPEN->value)->count();
        $inProgressCount = Ticket::where('status', TicketStatus::IN_PROGRESS->value)->count();
        $pendingCount = Ticket::where('status', TicketStatus::PENDING->value)->count();
        $resolvedCount = Ticket::where('status', TicketStatus::RESOLVED->value)->count();
        $closedCount = Ticket::where('status', TicketStatus::CLOSED->value)->count();
        $totalUnassigned = Ticket::whereNull('assigned_to_id')
            ->whereIn('status', [TicketStatus::OPEN->value, TicketStatus::IN_PROGRESS->value])
            ->count();

        return [
            Stat::make('Open Tickets', (string) $openCount)
                ->description('Tickets awaiting response')
                ->color('gray')
                ->icon('heroicon-o-inbox'),

            Stat::make('In Progress', (string) $inProgressCount)
                ->description('Currently being worked on')
                ->color('info')
                ->icon('heroicon-o-wrench-screwdriver'),

            Stat::make('Pending', (string) $pendingCount)
                ->description('Waiting for customer')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Unassigned', (string) $totalUnassigned)
                ->description('Needs assignment')
                ->color('danger')
                ->icon('heroicon-o-user-plus'),

            Stat::make('Resolved Today', (string) Ticket::where('status', TicketStatus::RESOLVED->value)
                ->whereDate('resolved_at', today())
                ->count())
                ->description('Resolved today')
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            Stat::make('Total Closed', (string) $closedCount)
                ->description('All time closed tickets')
                ->color('gray')
                ->icon('heroicon-o-archive-box'),
        ];
    }
}
