<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Makes "what was the last update of each activity?" fast, even after years of history.
     */
    public function up(): void
    {
        Schema::table('activity_updates', function (Blueprint $table) {
            $table->index(['activity_id', 'work_date']);
        });
    }

    /**
     * Undo the migration: remove the index.
     */
    public function down(): void
    {
        Schema::table('activity_updates', function (Blueprint $table) {
            // MySQL needs an index for the link to "activities", so give it back first.
            $table->index('activity_id', 'activity_updates_activity_id_foreign');
            $table->dropIndex(['activity_id', 'work_date']);
        });
    }
};
