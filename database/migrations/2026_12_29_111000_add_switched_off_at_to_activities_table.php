<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remember when an activity was switched off, so the days before that keep showing it.
     */
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->timestamp('switched_off_at')->nullable();
        });

        // For activities that are already switched off, the last change is the best date we have.
        DB::table('activities')->where('is_active', false)->update(['switched_off_at' => DB::raw('updated_at')]);
    }

    /**
     * Undo the migration: remove the column.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn('switched_off_at');
        });
    }
};
