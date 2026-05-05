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
        Schema::create('ticket_comments', function (Blueprint $table) {
            $table->id();

            // Foreign key to tickets
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();

            // Polymorphic user relation (any model can comment)
            $table->unsignedBigInteger('user_id');
            $table->string('user_type');
            $table->index(['user_type', 'user_id']);

            // Comment content
            $table->text('content');
            $table->boolean('is_internal')->default(false); // Internal notes vs public comments
            $table->boolean('is_edited')->default(false);

            // Timestamps
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_comments');
    }
};
