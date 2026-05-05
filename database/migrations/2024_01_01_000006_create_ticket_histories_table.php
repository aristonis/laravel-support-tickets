<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ticket_histories', function (Blueprint $table) {
            $table->id();

            // Foreign key to tickets
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();

            // Polymorphic user relation (who made the change)
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_type')->nullable();
            $table->index(['user_type', 'user_id']);

            // Change metadata
            $table->string('event_type'); // created, updated, status_changed, assigned, etc.
            $table->text('description');
            $table->json('old_values')->nullable(); // Previous values
            $table->json('new_values')->nullable(); // New values

            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_histories');
    }
};
