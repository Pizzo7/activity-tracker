<?php

namespace App\Console\Commands;

use App\Concerns\ProfileValidationRules;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Starts a real site with one admin. Nobody can register, so the first account is made here.
 * That admin then adds the activities and all the other people in the app.
 */
#[Signature('app:create-admin')]
#[Description('Create the first admin of a new site')]
class CreateAdmin extends Command
{
    use ProfileValidationRules;

    public function handle(): int
    {
        if (User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->error('There is already an admin. Sign in as that admin to add more people on the Staff page.');

            return self::FAILURE;
        }

        $answers = [
            'name' => trim((string) $this->ask('Full name')),
            'email' => Str::lower(trim((string) $this->ask('Email address'))),
            'staff_id' => trim((string) $this->ask('Staff ID')),
            'phone' => trim((string) $this->ask('Phone')),
            'job_title' => trim((string) $this->ask('Job title')),
            // secret() does not show what is typed.
            'password' => (string) $this->secret('Password'),
            'password_confirmation' => (string) $this->secret('Password again'),
        ];

        $validator = Validator::make($answers, [
            ...$this->profileRules(),
            'staff_id' => ['required', 'max:30', Rule::unique('users', 'staff_id')],
            'phone' => ['required', 'max:20'],
            'job_title' => ['required', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ], [
            'password.min' => 'The password must have at least 12 characters.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $problem) {
                $this->error($problem);
            }

            $this->line('Nothing was created. Please run the command again.');

            return self::FAILURE;
        }

        $admin = new User($answers);
        $admin->job_title_id = JobTitle::firstOrCreate(['name' => $answers['job_title']])->id;
        $admin->role = User::ROLE_ADMIN; // not fillable on purpose, so it is set here
        $admin->email_verified_at = now(); // the person at the keyboard knows the address
        $admin->save();

        $this->info("{$admin->name} can now sign in, and add the activities and the other people.");

        return self::SUCCESS;
    }
}
