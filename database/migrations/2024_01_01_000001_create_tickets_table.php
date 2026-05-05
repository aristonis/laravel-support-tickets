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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            // Polymorphic user relation (any model can own tickets)
            $table->unsignedBigInteger('user_id');
            $table->string('user_type');
            $table->index(['user_type', 'user_id']);

            // Ticket metadata
            $table->string('subject');
            $table->text('description');
            $table->string('status')->default('open');
            $table->string('priority')->default('normal');
            $table->string('type')->default('question');

            // Polymorphic assigned_to relation (any model can be assigned)
            $table->unsignedBigInteger('assigned_to_id')->nullable();
            $table->string('assigned_to_type')->nullable();
            $table->index(['assigned_to_type', 'assigned_to_id']);

            // Additional fields
            $table->string('tags')->nullable(); // Comma-separated for simple filtering
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('first_response_at')->nullable();

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Foreign indexes (optional, comment out if using polymorphic relations)
            // $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
