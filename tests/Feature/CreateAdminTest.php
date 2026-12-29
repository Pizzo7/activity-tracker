<?php

use App\Livewire\Activities\ManageActivities;
use App\Livewire\Staff\ManageStaff;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Testing\PendingCommand;
use Livewire\Livewire;

// Runs the command and answers its questions, one after the other.
function createAdmin(string $password = 'A-private-word-7', ?string $again = null, string $email = 'Esi@Company.test'): PendingCommand
{
    return test()->artisan('app:create-admin')
        ->expectsQuestion('Full name', 'Esi Boateng')
        ->expectsQuestion('Email address', $email)
        ->expectsQuestion('Staff ID', 'AS-0001')
        ->expectsQuestion('Phone', '020 000 0001')
        ->expectsQuestion('Job title', 'Support Team Lead')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Password again', $again ?? $password);
}

test('a new site starts with one admin, who then creates everything else in the app', function () {
    createAdmin()
        ->expectsOutputToContain('Esi Boateng can now sign in')
        ->doesntExpectOutputToContain('A-private-word-7')
        ->assertSuccessful();

    $admin = User::sole();
    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->email)->toBe('esi@company.test');

    $this->post(route('login.store'), ['email' => 'esi@company.test', 'password' => 'A-private-word-7']);
    $this->assertAuthenticatedAs($admin);
    $this->get(route('dashboard'))->assertOk()->assertSee('Add the first activity');
    $this->get(route('board'))->assertOk()->assertSee('Add the first activity');

    Livewire::test(ManageStaff::class)->call('create')
        ->set('name', 'Ama Owusu')->set('email', 'ama@company.test')->set('staffId', 'AS-0002')
        ->set('phone', '020 000 0002')->set('jobTitleId', jobTitle('Analyst'))
        ->call('save')->assertHasNoErrors();
    Livewire::test(ManageActivities::class)->call('create')->set('title', 'Check SMS count')->set('doneBy', 'everyone')->call('save')->assertHasNoErrors();

    expect(User::firstWhere('email', 'ama@company.test')->isAdmin())->toBeFalse()
        ->and(Activity::sole()->created_by)->toBe($admin->id);
});

test('it stops when there is already an admin, because that admin adds the others', function () {
    User::factory()->admin()->create();

    $this->artisan('app:create-admin')
        ->expectsOutputToContain('There is already an admin')
        ->assertFailed();

    expect(User::count())->toBe(1);
});

test('it creates nothing when an answer is not good enough', function (array $answers, string $reason) {
    User::factory()->create(['email' => 'taken@company.test']);

    createAdmin(...$answers)->expectsOutputToContain($reason)->assertFailed();

    expect(User::count())->toBe(1);
})->with([
    'a weak password' => [['password' => 'password'], 'at least 12 characters'],
    'two different passwords' => [['again' => 'Another-word-9'], 'match'],
    'an email that is used' => [['email' => 'taken@company.test'], 'already been taken'],
    'a wrong email' => [['email' => 'esi'], 'valid email'],
]);

test('demo data is not added to a site that started with a real admin', function () {
    createAdmin()->assertSuccessful();

    $this->seed();

    expect(User::count())->toBe(1)->and(Activity::count())->toBe(0);
});
