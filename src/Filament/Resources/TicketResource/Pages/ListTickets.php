<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\Pages;

use Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

/**
 * List tickets page.
 */
class ListTickets extends ListRecords
{
    /**
     * The resource class.
     */
    protected static string $resource = TicketResource::class;

    /**
     * Get the header actions.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
