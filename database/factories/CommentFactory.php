<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Database\Factories;

use Aristonis\LaravelSupportTickets\Models\Comment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for Comment model.
 *
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Comment>
     */
    protected $model = Comment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'content' => fake()->paragraphs(2, true),
            'is_internal' => fake()->boolean(20),
            'is_edited' => false,
            'ticket_id' => null,
            'user_id' => null,
            'user_type' => null,
        ];
    }

    /**
     * Indicate that the comment is internal.
     */
    public function internal(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_internal' => true,
        ]);
    }

    /**
     * Indicate that the comment is public.
     */
    public function public(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_internal' => false,
        ]);
    }

    /**
     * Indicate that the comment has been edited.
     */
    public function edited(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_edited' => true,
        ]);
    }
}
