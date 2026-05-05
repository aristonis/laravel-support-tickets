<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Feature\Filament;

use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for Filament integration.
 *
 * These tests are skipped if Filament is not installed.
 */
class FilamentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Filament resource class exists.
     */
    public function test_filament_resource_class_exists(): void
    {
        if (!$this->isFilamentInstalled()) {
            $this->markTestSkipped('Filament is not installed');
        }

        $this->assertTrue(class_exists(\Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource::class));
    }

    /**
     * Test Filament widget class exists.
     */
    public function test_filament_widget_class_exists(): void
    {
        if (!$this->isFilamentInstalled()) {
            $this->markTestSkipped('Filament is not installed');
        }

        $this->assertTrue(class_exists(\Aristonis\LaravelSupportTickets\Filament\Widgets\TicketStatsWidget::class));
    }

    /**
     * Test Filament resource has required methods.
     */
    public function test_filament_resource_has_required_methods(): void
    {
        if (!$this->isFilamentInstalled()) {
            $this->markTestSkipped('Filament is not installed');
        }

        $resourceClass = \Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource::class;

        $this->assertTrue(method_exists($resourceClass, 'form'));
        $this->assertTrue(method_exists($resourceClass, 'table'));
        $this->assertTrue(method_exists($resourceClass, 'getRelations'));
        $this->assertTrue(method_exists($resourceClass, 'getPages'));
    }

    /**
     * Check if Filament is installed.
     */
    protected function isFilamentInstalled(): bool
    {
        return class_exists(\Filament\FilamentServiceProvider::class)
            || class_exists(\Filament\Support\Facades\FilamentView::class);
    }
}
