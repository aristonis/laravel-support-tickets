<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Interface for user validation and authentication service.
 */
interface UserServiceInterface
{
    /**
     * Validate that a model is a valid user model.
     *
     * @param mixed $model The model to validate
     * @throws \Aristonis\LaravelSupportTickets\Exceptions\InvalidUserModelException
     */
    public function validateUserModel(mixed $model): void;

    /**
     * Check if a model is a valid user model.
     *
     * @param mixed $model The model to check
     */
    public function isValidUserModel(mixed $model): bool;

    /**
     * Get the currently authenticated user.
     *
     * @return Model|null
     */
    public function getCurrentUser(): ?Model;

    /**
     * Get the authenticated user or throw an exception.
     *
     * @throws \Illuminate\Auth\AuthenticationException
     */
    public function requireCurrentUser(): Model;

    /**
     * Check if a model is the currently authenticated user.
     *
     * @param Model $model The model to check
     */
    public function isCurrentUser(Model $model): bool;

    /**
     * Get the user model class from config.
     */
    public function getUserModelClass(): string;
}
