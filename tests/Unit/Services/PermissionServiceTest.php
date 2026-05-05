<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Services;

use Aristonis\LaravelSupportTickets\Services\PermissionService;
use Aristonis\LaravelSupportTickets\Services\SpatiePermissionService;
use Aristonis\LaravelSupportTickets\Tests\TestCase;

/**
 * Tests for PermissionService.
 */
class PermissionServiceTest extends TestCase
{
    protected PermissionService $service;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PermissionService();
    }

    /**
     * Test service can be instantiated.
     */
    public function test_service_can_be_instantiated(): void
    {
        $this->assertInstanceOf(PermissionService::class, $this->service);
    }

    /**
     * Test SpatiePermissionService can be instantiated.
     */
    public function test_spatie_permission_service_can_be_instantiated(): void
    {
        if ($this->isSpatiePermissionInstalled()) {
            $spatieService = new SpatiePermissionService();
            $this->assertInstanceOf(SpatiePermissionService::class, $spatieService);
        } else {
            $this->markTestSkipped('Spatie Permission is not installed');
        }
    }

    /**
     * Check if Spatie Permission is installed.
     */
    protected function isSpatiePermissionInstalled(): bool
    {
        return class_exists(\Spatie\Permission\PermissionServiceProvider::class);
    }
}
