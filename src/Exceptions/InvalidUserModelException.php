<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Exceptions;

use InvalidArgumentException;
use Stringable;

/**
 * Exception thrown when an invalid user model is provided.
 */
class InvalidUserModelException extends InvalidArgumentException
{
    /**
     * Create a new invalid user model exception.
     *
     * @param mixed $model The model that was provided
     * @param string $message The exception message
     */
    public function __construct(
        mixed $model,
        string $message = 'Invalid user model provided'
    ) {
        $modelType = is_object($model) ? $model::class : gettype($model);
        parent::__construct("{$message}: {$modelType}");
    }

    /**
     * Create an exception for a model that doesn't implement the required interface.
     */
    public static function notAuthenticatable(mixed $model): static
    {
        $modelType = is_object($model) ? $model::class : gettype($model);

        return new static(
            $model,
            "Model {$modelType} must implement Illuminate\\Contracts\\Auth\\Authenticatable"
        );
    }

    /**
     * Create an exception for a model that is not a valid Eloquent model.
     */
    public static function notEloquent(mixed $model): static
    {
        $modelType = is_object($model) ? $model::class : gettype($model);

        return new static(
            $model,
            "Model {$modelType} must extend Illuminate\\Database\\Eloquent\\Model"
        );
    }

    /**
     * Create an exception for a model without a primary key.
     */
    public static function noPrimaryKey(mixed $model): static
    {
        $modelType = is_object($model) ? $model::class : gettype($model);

        return new static(
            $model,
            "Model {$modelType} must have a primary key defined"
        );
    }

    /**
     * Create an exception for an unsaved model.
     */
    public static function notSaved(Stringable|string $model): static
    {
        return new static(
            $model,
            "Model must be saved before it can be associated with tickets"
        );
    }
}
