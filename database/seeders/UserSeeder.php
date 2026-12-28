<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * DEMO ONLY. All demo accounts share this password so reviewers can log in.
     * Real staff accounts must never use a shared password like this.
     */
    public const DEMO_PASSWORD = 'Password#2026';

    /**
     * Create one admin and two support staff.
     * Running this twice does not create duplicates (it looks up by email first).
     */
    public function run(): void
    {
        $this->makeUser('Kwame Boateng', 'admin@example.com', 'AS-0001', '024 000 0001', 'Support Team Lead', User::ROLE_ADMIN);
        $this->makeUser('Ama Owusu', 'ama@example.com', 'AS-0002', '024 000 0002', 'Applications Support Analyst', User::ROLE_SUPPORT);
        $this->makeUser('Kofi Mensah', 'kofi@example.com', 'AS-0003', '024 000 0003', 'Applications Support Analyst', User::ROLE_SUPPORT);
    }

    private function makeUser(
        string $name,
        string $email,
        string $staffId,
        string $phone,
        string $jobTitle,
        string $role,
    ): void {
        // Find the user by email, or start a new one.
        $user = User::firstOrNew(['email' => $email]);

        // These fields are allowed to be filled in (see #[Fillable] on the User model).
        $user->fill([
            'name' => $name,
            'staff_id' => $staffId,
            'phone' => $phone,
            'job_title' => $jobTitle,
            'password' => self::DEMO_PASSWORD, // hashed automatically by the model
        ]);

        // 'role' is not fillable on purpose, so we set it directly, in code we control.
        $user->role = $role;

        // Staff accounts are created by an admin, so there is no email to confirm.
        $user->email_verified_at = now();

        $user->save();
    }
}
