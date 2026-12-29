<?php

use App\Livewire\Activities\ManageActivities;
use App\Models\Activity;
use App\Models\AdminChange;
use App\Models\User;
use Livewire\Livewire;

test('an admin can open the activities page', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('activities.index'))->assertOk();
});

test('support staff cannot open the activities page', function () {
    $this->actingAs(User::factory()->create())->get(route('activities.index'))->assertForbidden();
});

test('guests are sent to the login page', function () {
    $this->get(route('activities.index'))->assertRedirect(route('login'));
});

test('an admin can add an activity', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(ManageActivities::class)
        ->call('create')
        ->set('title', 'Check SMS gateway')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false)
        ->assertSee('Check SMS gateway');

    $activity = Activity::sole();

    expect($activity->title)->toBe('Check SMS gateway')
        ->and($activity->created_by)->toBe($admin->id)
        ->and($activity->fresh()->is_active)->toBeTrue();
});

test('a title is required and must be unique', function () {
    Activity::create(['title' => 'Review logs', 'is_active' => true]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ManageActivities::class)
        ->call('create')
        ->call('save')
        ->assertHasErrors(['title' => 'required'])
        ->set('title', 'Review logs')
        ->call('save')
        ->assertHasErrors(['title' => 'unique']);
});

test('an admin can edit an activity and keep its title', function () {
    $activity = Activity::create(['title' => 'Review logs', 'is_active' => true]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ManageActivities::class)
        ->call('edit', $activity->id)
        ->assertSet('title', 'Review logs')
        ->set('description', 'Last 24 hours only.')
        ->call('save')
        ->assertHasNoErrors();

    expect($activity->fresh()->description)->toBe('Last 24 hours only.');
});

test('an activity is switched off, not deleted', function () {
    $activity = Activity::create(['title' => 'Review logs', 'is_active' => true]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ManageActivities::class)
        ->call('toggleActive', $activity->id);

    expect($activity->fresh()->is_active)->toBeFalse();
});

test('public registration is switched off', function () {
    $this->get('/register')->assertNotFound();
});

test('the page shows who changed what', function () {
    $admin = User::factory()->admin()->create(['name' => 'Kwame Boateng']);
    $page = Livewire::actingAs($admin)->test(ManageActivities::class);

    $page->call('create')->set('title', 'Review logs')->call('save');
    $id = Activity::sole()->id;
    $page->call('edit', $id)->set('title', 'Review all logs')->set('description', 'Every hour.')->call('save');
    $page->call('edit', $id)->call('save'); // nothing changed, so nothing to record
    $page->call('toggleActive', $id);

    expect(AdminChange::orderBy('id')->pluck('description')->all())->toBe([
        'Added "Review logs"',
        'Renamed "Review logs" to "Review all logs"',
        'Changed the instructions of "Review all logs"',
        'Switched off "Review all logs"',
    ]);
    $page->assertSee(['Recent changes', 'Switched off "Review all logs"', 'Kwame Boateng']);
});

test('activities can be searched by title and description', function () {
    Activity::create(['title' => 'Check backup', 'description' => 'Look at the night report.']);
    Activity::create(['title' => 'Count SMS']);

    Livewire::actingAs(User::factory()->admin()->create())->test(ManageActivities::class)
        ->set('search', 'NIGHT')->assertSee('Check backup')->assertDontSee('Count SMS')
        ->set('search', 'server')->assertSee('No activity matches your search.');
});
