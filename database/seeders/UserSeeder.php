<?php

namespace Database\Seeders;

use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Adds the four demo accounts.
 */
class UserSeeder extends Seeder
{
    // The two job titles that share the daily work. The activities belong to one of them.
    public const ANALYST = 'Applications Support Analyst';

    public const SYSTEMS = 'Systems Administrator';

    // Everyone can read this on GitHub, so it works only on your own computer and in the tests.
    private const PUBLIC_PASSWORD = 'Password#2026';

    /**
     * Create one admin and three support staff, but only when there are no accounts at all.
     * Existing people are never changed. If one step fails, no account is kept.
     */
    public function run(): void
    {
        if (User::exists()) {
            $this->command?->warn('Demo accounts skipped: there are already people. Nothing was changed.');

            return;
        }

        $password = $this->password();

        DB::transaction(function () use ($password) {
            $this->makeUser($password, 'Kwame Boateng', 'admin@example.com', 'AS-0001', '024 000 0001', 'Support Team Lead', User::ROLE_ADMIN);
            $this->makeUser($password, 'Ama Owusu', 'ama@example.com', 'AS-0002', '024 000 0002', self::ANALYST, User::ROLE_SUPPORT);
            $this->makeUser($password, 'Kofi Mensah', 'kofi@example.com', 'AS-0003', '024 000 0003', self::ANALYST, User::ROLE_SUPPORT);
            $this->makeUser($password, 'Esi Addo', 'esi@example.com', 'AS-0004', '024 000 0004', self::SYSTEMS, User::ROLE_SUPPORT);
        });
    }

    /**
     * The password for the demo accounts.
     * Everywhere except your own computer and the tests, it must be set, strong and private.
     */
    private function password(): string
    {
        $password = config('demo.password');

        if (app()->environment('local', 'testing')) {
            return $password ?: self::PUBLIC_PASSWORD;
        }

        $isStrong = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()]],
        )->passes();

        // The message never repeats the password, because it can end up in a log.
        if (! $isStrong || Str::contains($password, self::PUBLIC_PASSWORD, ignoreCase: true)) {
            throw new RuntimeException('Demo accounts need a private DEMO_PASSWORD here: at least 12 characters, '
                .'with capital and small letters, a number and a symbol. The password from the README is not allowed.');
        }

        return $password;
    }

    private function makeUser(
        string $password,
        string $name,
        string $email,
        string $staffId,
        string $phone,
        string $jobTitle,
        string $role,
    ): void {
        // These fields are allowed to be filled in (see #[Fillable] on the User model).
        $user = new User([
            'name' => $name,
            'email' => $email,
            'staff_id' => $staffId,
            'phone' => $phone,
            'job_title_id' => JobTitle::firstOrCreate(['name' => $jobTitle])->id,
            'password' => $password, // hashed automatically by the model
        ]);

        // 'role' is not fillable on purpose, so we set it directly, in code we control.
        $user->role = $role;

        // Staff accounts are created by an admin, so there is no email to confirm.
        $user->email_verified_at = now();

        $user->save();
    }
}
