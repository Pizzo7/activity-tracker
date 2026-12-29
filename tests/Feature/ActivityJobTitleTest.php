<?php

use App\Livewire\Activities\ManageActivities;
use App\Livewire\DailyBoard;
use App\Livewire\Dashboard;
use App\Livewire\Reports\ActivityReport;
use App\Livewire\Staff\ManageJobTitles;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Livewire\Livewire;

/*
 * Every activity belongs to one job title, or to everyone.
 * Support staff see only their own part of the work. An admin sees everything.
 */

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');

    $this->admin = User::factory()->admin()->create(['job_title_id' => jobTitle('Team Lead')]);
    $this->analyst = User::factory()->create(['name' => 'Ama Owusu', 'job_title_id' => jobTitle('System Analyst')]);
    $this->engineer = User::factory()->create(['name' => 'Kofi Mensah', 'job_title_id' => jobTitle('Platform Engineer')]);

    $add = fn (string $title, ?int $jobTitleId) => Activity::forceCreate([
        'title' => $title, 'job_title_id' => $jobTitleId, 'is_active' => true, 'created_at' => '2026-12-27 08:00:00',
    ]);

    $this->logs = $add('Review logs', jobTitle('System Analyst'));
    $this->servers = $add('Check servers', jobTitle('Platform Engineer'));
    $this->tickets = $add('Answer tickets', null);
});

/**
 * The titles this person has on the daily board.
 */
function titlesFor(User $user): array
{
    return Livewire::actingAs($user)->test(DailyBoard::class)->instance()->activities()->pluck('title')->all();
}

test('people see the activities of their own job title and those for everyone', function () {
    expect(titlesFor($this->analyst))->toBe(['Answer tickets', 'Review logs'])
        ->and(titlesFor($this->engineer))->toBe(['Answer tickets', 'Check servers'])
        ->and(titlesFor($this->admin))->toBe(['Answer tickets', 'Check servers', 'Review logs']);
});

test('someone without a job title sees only the activities for everyone', function () {
    expect(titlesFor(User::factory()->create()))->toBe(['Answer tickets']);
});

test('nobody can open the activity of another job title with a changed request', function () {
    Livewire::actingAs($this->analyst)->test(DailyBoard::class)->call('startUpdate', $this->servers->id)->assertNotFound();
});

test('an update is refused when the activity went to another job title meanwhile', function () {
    $board = Livewire::actingAs($this->analyst)->test(DailyBoard::class)->call('startUpdate', $this->logs->id);
    $this->logs->update(['job_title_id' => jobTitle('Platform Engineer')]);

    $board->call('saveUpdate')->assertNotFound();
    expect(ActivityUpdate::count())->toBe(0);
});

test('the board, the dashboard, the report and its download hide the work of others', function () {
    ActivityUpdate::create(['activity_id' => $this->servers->id, 'user_id' => $this->engineer->id, 'work_date' => '2026-12-29', 'status' => 'pending', 'remark' => 'Disk is full.']);

    Livewire::actingAs($this->analyst);
    Livewire::test(DailyBoard::class)->assertDontSee('Check servers')->assertDontSee('Disk is full.');
    Livewire::test(Dashboard::class)->assertDontSee('Check servers')->assertSee('Review logs');

    $report = Livewire::test(ActivityReport::class)->set('from', '2026-12-27')->set('to', '2026-12-29')
        ->assertDontSee('Disk is full.')->assertDontSee('Check servers')->assertSee('Review logs');
    expect($report->instance()->totals()['updates'])->toBe(0)
        ->and(base64_decode($report->call('export')->effects['download']['content']))->not->toContain('Check servers');

    // A search must not find it either.
    $report->set('search', 'Disk')->assertDontSee('Check servers');

    Livewire::actingAs($this->admin)->test(ActivityReport::class)->assertSee('Disk is full.');
});

test('only the people who see the activity get a notification', function () {
    Livewire::actingAs($this->engineer)->test(DailyBoard::class)
        ->call('startUpdate', $this->servers->id)->set('status', 'pending')->set('remark', 'Disk is full.')->call('saveUpdate');

    expect($this->admin->notifications()->count())->toBe(1)
        ->and($this->analyst->notifications()->count())->toBe(0);
});

test('an admin must choose who does a new activity', function () {
    $page = Livewire::actingAs($this->admin)->test(ManageActivities::class)->call('create')->set('title', 'Check backup');

    $page->call('save')->assertHasErrors(['doneBy' => 'required'])->assertSee('Choose who does this work.')
        ->set('doneBy', '999')->call('save')->assertHasErrors(['doneBy' => 'in'])
        ->set('doneBy', (string) jobTitle('Platform Engineer'))->call('save')->assertHasNoErrors();

    expect(titlesFor($this->engineer))->toContain('Check backup')
        ->and(titlesFor($this->analyst))->not->toContain('Check backup');
});

test('an admin can give an activity to another job title or to everyone', function () {
    $page = Livewire::actingAs($this->admin)->test(ManageActivities::class)->call('edit', $this->logs->id)
        ->assertSet('doneBy', (string) jobTitle('System Analyst'))
        ->set('doneBy', (string) jobTitle('Platform Engineer'))->call('save')->assertSee('Gave "Review logs" to Platform Engineer');

    $page->call('edit', $this->logs->id)->set('doneBy', 'everyone')->call('save')->assertSee('Gave "Review logs" to everyone');

    expect($this->logs->refresh()->job_title_id)->toBeNull();
});

test('an admin can filter the activities by job title', function () {
    $page = Livewire::actingAs($this->admin)->test(ManageActivities::class);
    $titles = fn (): array => $page->instance()->activities()->pluck('title')->all();

    $page->set('jobTitle', (string) jobTitle('Platform Engineer'));
    expect($titles())->toBe(['Check servers']);

    $page->set('jobTitle', 'everyone');
    expect($titles())->toBe(['Answer tickets']);

    $page->call('clearFilters');
    expect($titles())->toHaveCount(3);
});

test('a job title that still has activities cannot be removed', function () {
    $this->engineer->update(['job_title_id' => jobTitle('System Analyst')]); // now only an activity has it

    Livewire::actingAs($this->admin)->test(ManageJobTitles::class)->call('delete', jobTitle('Platform Engineer'))->assertForbidden();
});

test('a report can be filtered by the job title of the activity', function () {
    $update = fn (Activity $activity, User $user, string $remark) => ActivityUpdate::create([
        'activity_id' => $activity->id, 'user_id' => $user->id, 'work_date' => '2026-12-28', 'status' => 'done', 'remark' => $remark,
    ]);
    $update($this->logs, $this->admin, 'Logs are clean.'); // the admin helped the analysts
    $update($this->servers, $this->engineer, 'Servers are fine.');
    $update($this->tickets, $this->analyst, 'Tickets answered.');

    $report = Livewire::actingAs($this->admin)->test(ActivityReport::class)->set('from', '2026-12-27')->set('to', '2026-12-28');

    $report->set('jobTitle', (string) jobTitle('System Analyst'))->assertSee('Logs are clean.')->assertDontSee('Servers are fine.')->assertDontSee('Tickets answered.');
    expect($report->instance()->totals()['updates'])->toBe(1)
        ->and(array_column($report->instance()->missed(), 'title'))->toBe(['Review logs']);

    $csv = base64_decode($report->call('export')->effects['download']['content']);
    expect($csv)->toContain('System Analyst')->not->toContain('Check servers');

    $report->set('jobTitle', 'everyone')->assertSee('Tickets answered.')->assertDontSee('Logs are clean.')
        ->call('clearFilters')->assertSee('Logs are clean.')->assertSee('Servers are fine.');
});

test('support staff cannot use the report filter to see the work of others', function () {
    ActivityUpdate::create(['activity_id' => $this->servers->id, 'user_id' => $this->engineer->id, 'work_date' => '2026-12-28', 'status' => 'done', 'remark' => 'Servers are fine.']);

    Livewire::actingAs($this->analyst)->test(ActivityReport::class)
        ->assertSee('System Analyst')->assertDontSee('Platform Engineer') // the choices in the filter
        ->set('jobTitle', (string) jobTitle('Platform Engineer'))->assertDontSee('Servers are fine.')->assertDontSee('Check servers');
});
