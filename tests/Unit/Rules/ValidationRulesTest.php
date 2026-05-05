<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Rules;

use Aristonis\LaravelSupportTickets\Rules\ValidTicketPriority;
use Aristonis\LaravelSupportTickets\Rules\ValidTicketStatus;
use Aristonis\LaravelSupportTickets\Tests\TestCase;

/**
 * Tests for validation rules.
 */
class ValidationRulesTest extends TestCase
{
    /**
     * Test ValidTicketStatus rule with valid values.
     */
    public function test_valid_ticket_status_with_valid_values(): void
    {
        $rule = new ValidTicketStatus();
        $validValues = ['open', 'in_progress', 'pending', 'resolved', 'closed'];

        foreach ($validValues as $value) {
            $passed = true;
            $rule->validate('status', $value, function () use (&$passed) {
                $passed = false;
            });

            $this->assertTrue($passed, "Status '{$value}' should be valid");
        }
    }

    /**
     * Test ValidTicketStatus rule with invalid values.
     */
    public function test_valid_ticket_status_with_invalid_values(): void
    {
        $rule = new ValidTicketStatus();
        $invalidValues = ['invalid', 'unknown', 'pending_review'];

        foreach ($invalidValues as $value) {
            $failed = false;
            $rule->validate('status', $value, function () use (&$failed) {
                $failed = true;
            });

            $this->assertTrue($failed, "Status '{$value}' should be invalid");
        }
    }

    /**
     * Test ValidTicketPriority rule with valid values.
     */
    public function test_valid_ticket_priority_with_valid_values(): void
    {
        $rule = new ValidTicketPriority();
        $validValues = ['low', 'normal', 'high', 'urgent'];

        foreach ($validValues as $value) {
            $passed = true;
            $rule->validate('priority', $value, function () use (&$passed) {
                $passed = false;
            });

            $this->assertTrue($passed, "Priority '{$value}' should be valid");
        }
    }

    /**
     * Test ValidTicketPriority rule with invalid values.
     */
    public function test_valid_ticket_priority_with_invalid_values(): void
    {
        $rule = new ValidTicketPriority();
        $invalidValues = ['critical', 'medium', 'low_priority'];

        foreach ($invalidValues as $value) {
            $failed = false;
            $rule->validate('priority', $value, function () use (&$failed) {
                $failed = true;
            });

            $this->assertTrue($failed, "Priority '{$value}' should be invalid");
        }
    }
}
