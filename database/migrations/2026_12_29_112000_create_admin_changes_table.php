<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Build the "admin_changes" table: one row for every change an admin makes
     * to an activity or a staff account. Rows are only ever added.
     */
    public function up(): void
    {
        Schema::create('admin_changes', function (Blueprint $table) {
            $table->id();

            // The admin who made the change.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            // Which page it belongs to: 'activities' or 'staff'.
            $table->string('area', 20);

            // What changed, in plain words. It never holds a password.
            $table->text('description');

            $table->timestamp('created_at');

            $table->index(['area', 'id']);
        });
    }

    /**
     * Undo the migration: remove the table.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_changes');
    }
};
