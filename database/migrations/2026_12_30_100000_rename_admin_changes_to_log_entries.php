<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The table held only what admins changed. Now it also holds sign-ins and account changes of everyone,
     * so it gets a name that fits. The rows stay as they are.
     */
    public function up(): void
    {
        Schema::rename('admin_changes', 'log_entries');
    }

    public function down(): void
    {
        Schema::rename('log_entries', 'admin_changes');
    }
};
