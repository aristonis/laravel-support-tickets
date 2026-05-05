<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Services;

use Aristonis\LaravelSupportTickets\Contracts\UserServiceInterface;
use Aristonis\LaravelSupportTickets\Exceptions\InvalidUserModelException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Service for user validation and authentication.
 */
class UserService implements UserServiceInterface
{
    /**
     * @inheritDoc
     */
    public function validateUserModel(mixed $model): void
    {
        if (!$this->isValidUserModel($model)) {
            if (!is_object($model)) {
                throw new InvalidUserModelException($model, 'User model must be an object');
            }

            if (!$model instanceof Model) {
                throw InvalidUserModelException::notEloquent($model);
            }

            if ($model->getKey() === null) {
                throw InvalidUserModelException::noPrimaryKey($model);
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function isValidUserModel(mixed $model): bool
    {
        if (!is_object($model)) {
            return false;
        }

        if (!$model instanceof Model) {
            return false;
        }

        if ($model->getKey() === null) {
            return false;
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function getCurrentUser(): ?Model
    {
        $user = Auth::user();

        if ($user instanceof Model) {
            return $user;
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function requireCurrentUser(): Model
    {
        $user = $this->getCurrentUser();

        if ($user === null) {
            throw new \Illuminate\Auth\AuthenticationException('User not authenticated');
        }

        return $user;
    }

    /**
     * @inheritDoc
     */
    public function isCurrentUser(Model $model): bool
    {
        $currentUser = $this->getCurrentUser();

        if ($currentUser === null) {
            return false;
        }

        return $currentUser->is($model);
    }

    /**
     * @inheritDoc
     */
    public function getUserModelClass(): string
    {
        return config('support-tickets.user_model', \App\Models\User::class);
    }

    /**
     * Get the authenticated user ID.
     */
    public function getCurrentUserId(): ?int
    {
        $user = $this->getCurrentUser();

        if ($user === null) {
            return null;
        }

        $key = $user->getKey();

        if (is_numeric($key)) {
            return (int) $key;
        }

        return null;
    }

    /**
     * Get the authenticated user type (class name).
     */
    public function getCurrentUserType(): ?string
    {
        $user = $this->getCurrentUser();

        if ($user === null) {
            return null;
        }

        return $user::class;
    }
}
