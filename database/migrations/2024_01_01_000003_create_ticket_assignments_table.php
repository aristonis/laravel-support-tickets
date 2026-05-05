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
        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();

            // Foreign key to tickets
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();

            // Polymorphic assignee relation (any model can be assigned)
            $table->unsignedBigInteger('assignee_id');
            $table->string('assignee_type');
            $table->index(['assignee_type', 'assignee_id']);

            // Polymorphic assigned_by relation (who made the assignment)
            $table->unsignedBigInteger('assigned_by_id');
            $table->string('assigned_by_type');
            $table->index(['assigned_by_type', 'assigned_by_id']);

            // Assignment metadata
            $table->text('reason')->nullable();
            $table->enum('action', ['assigned', 'unassigned', 'reassigned'])->default('assigned');

            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_assignments');
    }
};
