<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Build the "activities" table.
     *
     * An activity is one standing daily job for the support team,
     * for example "Compare daily SMS count with the logs".
     * Activities are switched off (is_active = false), never deleted,
     * so the history that points to them is never lost.
     */
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();

            // Short name of the job. Unique so the same job is not added twice.
            $table->string('title', 150)->unique();

            // Optional longer explanation of what the person must do.
            $table->text('description')->nullable();

            // false = hidden from the daily board, but kept for old reports.
            $table->boolean('is_active')->default(true);

            // The admin who added the activity. If that user is removed, keep the activity.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Undo the migration: remove the table.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
