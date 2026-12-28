<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Fill the database with demo data.
     *
     * The order matters: users first, then activities (which point to an admin),
     * then the sample updates (which point to both).
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ActivitySeeder::class,
            ActivityUpdateSeeder::class,
        ]);
    }
}
