<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\Pages;

use Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit ticket page.
 */
class EditTicket extends EditRecord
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
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Get the redirect URL after saving.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
