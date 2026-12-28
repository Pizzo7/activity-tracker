<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the staff "bio details" to the existing users table.
     *
     * The assignment asks us to capture the details of the person who
     * updates an activity. We store them on the user, and each update
     * points to that user.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Company staff number. Unique, but optional for old rows.
            $table->string('staff_id', 30)->nullable()->unique();

            $table->string('phone', 20)->nullable();

            $table->string('job_title', 100)->nullable();

            // 'admin' can manage activities and users; 'support' can update statuses.
            $table->string('role', 20)->default('support');
        });
    }

    /**
     * Undo the migration: remove the four columns.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['staff_id']);
            $table->dropColumn(['staff_id', 'phone', 'job_title', 'role']);
        });
    }
};
