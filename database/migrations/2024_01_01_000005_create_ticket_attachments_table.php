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
        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();

            // Polymorphic attachable relation (attachments can belong to tickets or comments)
            $table->unsignedBigInteger('attachable_id');
            $table->string('attachable_type');
            $table->index(['attachable_type', 'attachable_id']);

            // File metadata
            $table->string('file_name');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size'); // in bytes
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('url')->nullable(); // For external URLs

            // Polymorphic uploader relation
            $table->unsignedBigInteger('uploaded_by_id');
            $table->string('uploaded_by_type');
            $table->index(['uploaded_by_type', 'uploaded_by_id']);

            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_attachments');
    }
};
