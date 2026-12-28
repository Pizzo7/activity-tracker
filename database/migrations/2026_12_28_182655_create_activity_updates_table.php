<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Build the "activity_updates" table.
     *
     * Every time someone sets a status on an activity, we add ONE new row.
     * We never edit or delete old rows. This gives a full history of
     * who did what and when, which is what the handover view needs.
     */
    public function up(): void
    {
        Schema::create('activity_updates', function (Blueprint $table) {
            $table->id();

            // Which activity was updated.
            // restrictOnDelete: an activity that has history cannot be deleted.
            $table->foreignId('activity_id')->constrained()->restrictOnDelete();

            // Who made the update (their staff details live in the users table).
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            // The day this update belongs to (not the same as the time it was made).
            $table->date('work_date');

            // Either 'pending' or 'done'.
            $table->string('status', 20);

            // Optional note from the person, for example "Logs show 12 fewer SMS".
            $table->text('remark')->nullable();

            // created_at is the exact time the update was made.
            $table->timestamps();

            // Makes the daily board and the date-range reports fast.
            $table->index(['work_date', 'activity_id']);
        });
    }

    /**
     * Undo the migration: remove the table.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_updates');
    }
};
