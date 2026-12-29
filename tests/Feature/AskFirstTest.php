<?php

use App\Models\Activity;
use App\Models\User;

/*
 * Actions that take something away ask "Are you sure?" first.
 * The button itself must never run the action; only the "Yes" of the window does.
 */

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('switching off a person asks first, switching on does not', function () {
    $ama = User::factory()->create(['name' => 'Ama Owusu']);

    $this->get(route('staff.index'))
        ->assertSee('Switch off Ama Owusu?')
        ->assertDontSee('wire:click="toggleActive('.$ama->id.')"', escape: false);

    $ama->forceFill(['is_active' => false])->save();

    $this->get(route('staff.index'))
        ->assertDontSee('Switch off Ama Owusu?')
        ->assertSee('wire:click="toggleActive('.$ama->id.')"', escape: false);
});

test('switching off and deleting an activity ask first', function () {
    $activity = Activity::create(['title' => 'Check backup']);

    $this->get(route('activities.index'))
        ->assertSee(['Yes, switch off', 'Yes, delete'])
        ->assertDontSee('wire:click="toggleActive('.$activity->id.')"', escape: false)
        ->assertDontSee('wire:click="delete('.$activity->id.')"', escape: false);
});

test('a name with quotes or code in it cannot break out of the question', function () {
    User::factory()->create(['name' => "Kofi\"'<script>alert(1)</script>"]);

    $this->get(route('staff.index'))->assertOk()->assertDontSee('<script>alert(1)</script>', escape: false);
});
