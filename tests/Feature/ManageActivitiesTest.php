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
        ->set('doneBy', 'everyone')->set('title', 'Check SMS gateway')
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

    $page->call('create')->set('doneBy', 'everyone')->set('title', 'Review logs')->call('save');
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

test('an activity can be deleted only while it has no updates', function () {
    $admin = User::factory()->admin()->create();
    $colleague = User::factory()->create();

    $page = Livewire::actingAs($admin)->test(ManageActivities::class)->call('create')->set('doneBy', 'everyone')->set('title', 'Added by mistake')->call('save');
    expect($colleague->notifications()->count())->toBe(1);

    $page->call('delete', Activity::sole()->id)->assertSee('No activities yet');
    expect(Activity::count())->toBe(0)
        ->and($colleague->notifications()->count())->toBe(0) // it would lead nowhere
        ->and(AdminChange::latest('id')->first()->description)->toBe('Deleted "Added by mistake"');

    $used = Activity::create(['title' => 'Check backup']);
    $used->updates()->create(['user_id' => $colleague->id, 'work_date' => today(), 'status' => 'done']);

    $page->call('delete', $used->id)->assertForbidden();
    expect(Activity::count())->toBe(1);
});

test('the newest activities come first, and they can be filtered by when they were added', function () {
    $this->travelTo('2026-12-29 10:00:00');
    $add = fn (string $title, string $date, bool $isActive = true) => Activity::forceCreate(['title' => $title, 'is_active' => $isActive, 'created_at' => "{$date} 09:00:00"]);
    $add('Check backup', '2026-11-01');
    $add('Review logs', '2026-12-23');
    $add('Count SMS', '2026-12-29');
    $add('Old report', '2026-12-28', false);

    $page = Livewire::actingAs(User::factory()->admin()->create())->test(ManageActivities::class);
    $titles = fn (): array => $page->instance()->activities()->pluck('title')->all();

    expect($titles())->toBe(['Count SMS', 'Review logs', 'Check backup', 'Old report']);

    $page->set('added', '1');
    expect($titles())->toBe(['Count SMS']);
    $page->set('added', '7');
    expect($titles())->toBe(['Count SMS', 'Review logs', 'Old report']);
    $page->set('show', 'off')->assertSee('1 of 4');
    expect($titles())->toBe(['Old report']);

    $page->call('clearFilters')->set('sort', 'title');
    expect($titles())->toBe(['Check backup', 'Count SMS', 'Review logs', 'Old report']);
});

test('the activities are shown ten on a page, and a filter goes back to the first page', function () {
    foreach (range(1, 11) as $number) {
        Activity::forceCreate(['title' => "Activity {$number}", 'is_active' => true, 'created_at' => now()->subDays($number)]);
    }

    $page = Livewire::actingAs(User::factory()->admin()->create())->test(ManageActivities::class);
    $titles = fn (): array => $page->instance()->activities()->pluck('title')->all();

    expect($titles())->toHaveCount(10)->not->toContain('Activity 11');

    $page->call('setPage', 2);
    expect($titles())->toBe(['Activity 11']);

    $page->set('search', 'Activity 5');
    expect($titles())->toBe(['Activity 5']);

    // Deleting the only activity of the second page goes back to the first.
    $page->call('clearFilters')->call('setPage', 2)->call('delete', Activity::firstWhere('title', 'Activity 11')->id);
    expect($titles())->toHaveCount(10);
});
