<?php

use App\Enums\ActivityStatus;
use App\Livewire\PendingBell;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');

    $this->ama = User::factory()->create(['name' => 'Ama Owusu']);
    $this->activity = Activity::forceCreate(['title' => 'Check SMS count', 'is_active' => true, 'created_at' => '2026-12-01 08:00:00']);
});

test('the top bar greets the person by first name, to suit the time of day', function (string $time, string $greeting) {
    $this->travelTo("2026-12-29 {$time}");

    $this->actingAs($this->ama)->get(route('reports.index'))
        ->assertSeeText("{$greeting}, Ama")
        ->assertSee([route('profile.edit'), route('logout')]);
})->with([
    ['08:00', 'Good morning'],
    ['12:00', 'Good afternoon'],
    ['17:00', 'Good evening'],
]);

test('the bell lists pending work with the last remark, and clears it when it is done', function () {
    $update = ['activity_id' => $this->activity->id, 'user_id' => $this->ama->id, 'work_date' => '2026-12-29'];

    $bell = Livewire::actingAs($this->ama)->test(PendingBell::class)
        ->assertSee(['Check SMS count', 'No update yet today']);

    ActivityUpdate::create([...$update, 'status' => ActivityStatus::Pending, 'remark' => 'Waiting for the logs.']);
    $bell->dispatch('activities-changed')->assertSee('Ama Owusu: Waiting for the logs.');

    ActivityUpdate::create([...$update, 'status' => ActivityStatus::Done]);
    $bell->dispatch('activities-changed')->assertDontSee('Check SMS count')->assertSee('Nothing is pending.');
});

test('the menu shows which type of user is logged in', function () {
    $this->actingAs($this->ama)->get(route('dashboard'))->assertSeeTextInOrder(['Activity Tracker', 'Support staff', 'Dashboard', 'Daily board']);

    $this->ama->forceFill(['role' => User::ROLE_ADMIN])->save();

    $this->get(route('dashboard'))->assertSeeTextInOrder(['Activity Tracker', 'Admin', 'Dashboard', 'Daily board']);
});

test('the bell shows the reason from today, even when yesterday is updated later', function () {
    $update = ['activity_id' => $this->activity->id, 'user_id' => $this->ama->id];
    ActivityUpdate::create([...$update, 'work_date' => '2026-12-29', 'status' => ActivityStatus::Pending, 'remark' => 'Reason from today.']);
    ActivityUpdate::create([...$update, 'work_date' => '2026-12-28', 'status' => ActivityStatus::Done, 'remark' => 'Finished yesterday.']);

    Livewire::actingAs($this->ama)->test(PendingBell::class)
        ->assertSee('Reason from today.')
        ->assertDontSee('No update yet today');
});
