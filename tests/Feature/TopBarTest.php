<?php

use App\Models\Activity;
use App\Models\User;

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

test('the menu shows which type of user is logged in', function () {
    $this->actingAs($this->ama)->get(route('dashboard'))->assertSeeTextInOrder(['Activity Tracker', 'Support staff', 'Dashboard', 'Daily board']);

    $this->ama->forceFill(['role' => User::ROLE_ADMIN])->save();

    $this->get(route('dashboard'))->assertSeeTextInOrder(['Activity Tracker', 'Admin', 'Dashboard', 'Daily board']);
});
