<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starts all the demo data, in the right order.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Fill an EMPTY database with demo data. This is for demonstrations, not for real use.
     *
     * If there is already a person or an activity, nothing is changed. We do not look for the demo
     * rows by name, because an admin can change names, titles and emails.
     *
     * The order matters: users first, then activities (which point to an admin),
     * then the sample updates (which point to both).
     */
    public function run(): void
    {
        if (User::exists() || Activity::exists()) {
            $this->command?->warn('Demo data skipped: this database already has people or activities. Nothing was changed.');

            return;
        }

        // All or nothing: if one step fails, the database stays empty and it can be run again.
        DB::transaction(fn () => $this->call([
            UserSeeder::class,
            ActivitySeeder::class,
            ActivityUpdateSeeder::class,
        ]));
    }
}
