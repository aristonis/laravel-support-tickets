<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Services;

use Aristonis\LaravelSupportTickets\Services\UserService;
use Aristonis\LaravelSupportTickets\Tests\TestCase;

/**
 * Tests for UserService.
 */
class UserServiceTest extends TestCase
{
    protected UserService $service;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new UserService();
    }

    /**
     * Test service can be instantiated.
     */
    public function test_service_can_be_instantiated(): void
    {
        $this->assertInstanceOf(UserService::class, $this->service);
    }

    /**
     * Test getUserModelClass returns configured model.
     */
    public function test_get_user_model_class(): void
    {
        $modelClass = $this->service->getUserModelClass();

        $this->assertIsString($modelClass);
        $this->assertNotEmpty($modelClass);
    }

    /**
     * Test isValidUserModel with invalid input.
     */
    public function test_is_valid_user_model_with_invalid_input(): void
    {
        $this->assertFalse($this->service->isValidUserModel(null));
        $this->assertFalse($this->service->isValidUserModel('string'));
        $this->assertFalse($this->service->isValidUserModel(123));
    }

    /**
     * Test validateUserModel throws exception for invalid input.
     */
    public function test_validate_user_model_throws_exception(): void
    {
        $this->expectException(\Aristonis\LaravelSupportTickets\Exceptions\InvalidUserModelException::class);

        $this->service->validateUserModel(null);
    }
}
