<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\Pages;

use Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create ticket page.
 */
class CreateTicket extends CreateRecord
{
    /**
     * The resource class.
     */
    protected static string $resource = TicketResource::class;

    /**
     * Get the redirect URL after creation.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
