<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Rules;

use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validation rule for ticket priority.
 */
class ValidTicketPriority implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value)) {
            $value = strtolower($value);
        }

        $validPriorities = array_column(TicketPriority::cases(), 'value');

        if (!in_array($value, $validPriorities, true)) {
            $fail("The {$attribute} must be one of: " . implode(', ', $validPriorities));
        }
    }
}
