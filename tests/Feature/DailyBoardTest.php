<?php

use App\Enums\ActivityStatus;
use App\Livewire\Activities\ManageActivities;
use App\Livewire\DailyBoard;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    // Freeze the clock so the tests give the same answer at any hour.
    $this->travelTo('2026-12-29 10:00:00');

    $this->ama = User::factory()->create(['name' => 'Ama Owusu', 'staff_id' => 'AS-0002', 'phone' => '024 000 0002']);
    $this->activity = Activity::forceCreate(['title' => 'Check SMS count', 'is_active' => true, 'created_at' => '2026-12-01 08:00:00']);
});

function leaveUpdate(Activity $activity, User $user, string $date, ActivityStatus $status, string $remark): void
{
    ActivityUpdate::create([
        'activity_id' => $activity->id,
        'user_id' => $user->id,
        'work_date' => $date,
        'status' => $status,
        'remark' => $remark,
    ]);
}

test('support staff can update an activity, and who and when are recorded', function () {
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertSee('0 of 1 done')
        ->call('startUpdate', $this->activity->id)
        ->set('status', 'done')
        ->set('remark', 'Counts match.')
        ->call('saveUpdate')
        ->assertHasNoErrors()
        ->assertSee(['1 of 1 done', 'Ama Owusu', 'AS-0002', '024 000 0002', 'Counts match.', '10:00']);

    $update = ActivityUpdate::sole();

    expect($update->user_id)->toBe($this->ama->id)
        ->and($update->status)->toBe(ActivityStatus::Done)
        ->and($update->work_date->toDateString())->toBe('2026-12-29')
        ->and($update->created_at->format('Y-m-d H:i'))->toBe('2026-12-29 10:00');
});

test('the handover list shows every update of the day, newest first', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-29', ActivityStatus::Pending, 'Waiting for logs.');
    leaveUpdate($this->activity, $this->ama, '2026-12-29', ActivityStatus::Done, 'Counts match.');

    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertSeeInOrder(['Updates by the team', 'Counts match.', 'Ama Owusu', 'Waiting for logs.', 'Ama Owusu']);
});

test('a second update is added and the first one is kept', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-29', ActivityStatus::Pending, 'Waiting for logs.');

    Livewire::actingAs(User::factory()->create())
        ->test(DailyBoard::class)
        ->call('startUpdate', $this->activity->id)
        ->call('saveUpdate')
        ->assertHasNoErrors()
        ->assertSee(['1 of 1 done', 'Waiting for logs.']);

    expect(ActivityUpdate::count())->toBe(2);
});

test('a pending update needs a remark', function () {
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->call('startUpdate', $this->activity->id)
        ->set('status', 'pending')
        ->call('saveUpdate')
        ->assertHasErrors('remark');

    expect(ActivityUpdate::count())->toBe(0);
});

test('a status other than pending or done is refused', function () {
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->call('startUpdate', $this->activity->id)
        ->set('status', 'finished')
        ->call('saveUpdate')
        ->assertHasErrors('status');
});

test('work left pending yesterday is shown today', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Pending, 'Vendor has not replied.');

    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertSee(['Left pending on Mon 28 Dec', 'Vendor has not replied.']);
});

test('each day shows only its own updates', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Done, 'Yesterday note.');

    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertDontSee('Yesterday note.')
        ->set('date', '2026-12-28')
        ->assertSee(['Yesterday note.', '1 of 1 done']);
});

test('older days are read-only', function () {
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->set('date', '2026-12-20')
        ->assertSee('This day is closed')
        ->call('startUpdate', $this->activity->id)
        ->call('saveUpdate')
        ->assertForbidden();

    expect(ActivityUpdate::count())->toBe(0);
});

test('a wrong or future date becomes today', function (string $date) {
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->set('date', $date)
        ->assertSet('date', '2026-12-29');
})->with(['2027-01-05', 'hello', '2026-02-31', '']);

test('a switched-off activity leaves the board but keeps its old days', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Done, 'All good.');
    $this->activity->update(['is_active' => false]);

    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertDontSee('Check SMS count')
        ->set('date', '2026-12-28')
        ->assertSee('Check SMS count');
});

test('unfinished work stays in the handover after its activity is switched off, until it is done', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-10', ActivityStatus::Pending, 'Vendor has not replied.');
    $this->activity->update(['is_active' => false]);

    // It is still here 19 days later, clearly marked, and can be finished.
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertSee(['Check SMS count', 'Switched off', 'Left pending on Thu 10 Dec', 'Vendor has not replied.'])
        ->call('startUpdate', $this->activity->id)
        ->call('saveUpdate')
        ->assertHasNoErrors()
        ->assertSee('1 of 1 done');

    // The next day, nothing is left to hand over.
    $this->travelTo('2026-12-30 08:00:00');

    Livewire::actingAs($this->ama)->test(DailyBoard::class)->assertDontSee('Check SMS count');
});

test('the last update decides, so work finished later is not shown as pending', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-27', ActivityStatus::Pending, 'Still waiting.');
    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Done, 'All good.');
    $this->activity->update(['is_active' => false]);

    Livewire::actingAs($this->ama)->test(DailyBoard::class)->assertDontSee('Check SMS count');
});

test('an activity does not appear on days before it was added', function () {
    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->set('date', '2026-11-30')
        ->assertDontSee('Check SMS count');
});

test('a board left open overnight moves to the new day, and never saves to the wrong one', function () {
    $board = Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->call('startUpdate', $this->activity->id)
        ->set('status', 'pending')
        ->set('remark', 'Waiting for logs.');

    $this->travelTo('2026-12-30 08:00:00');

    // Nothing is saved yet. The words stay, and the person is told which day it will be.
    $board->call('saveUpdate')
        ->assertSet('date', '2026-12-30')
        ->assertSet('showForm', true)
        ->assertSet('remark', 'Waiting for logs.')
        ->assertSee('A new day has started');
    expect(ActivityUpdate::count())->toBe(0);

    $board->call('saveUpdate')->assertHasNoErrors();
    expect(ActivityUpdate::sole()->work_date->toDateString())->toBe('2026-12-30');
});

test('the refresh every 30 seconds also moves the board to the new day', function () {
    $board = Livewire::actingAs($this->ama)->test(DailyBoard::class);

    $this->travelTo('2026-12-30 00:01:00');

    $board->call('refreshBoard')->assertSet('date', '2026-12-30')->assertSee('Wednesday 30 December');
});

test('someone who chose yesterday on purpose stays on yesterday', function () {
    $board = Livewire::actingAs($this->ama)->test(DailyBoard::class)->set('date', '2026-12-28');

    $board->call('refreshBoard')->call('startUpdate', $this->activity->id)->call('saveUpdate')->assertHasNoErrors();

    expect(ActivityUpdate::sole()->work_date->toDateString())->toBe('2026-12-28');
});

test('an old open form warns when a colleague has updated the activity in the meantime', function () {
    $kofi = User::factory()->create(['name' => 'Kofi Mensah']);
    $form = Livewire::actingAs($kofi)
        ->test(DailyBoard::class)
        ->call('startUpdate', $this->activity->id)
        ->set('status', 'pending')
        ->set('remark', 'Still waiting.');

    leaveUpdate($this->activity, $this->ama, '2026-12-29', ActivityStatus::Done, 'Counts match.');

    $form->call('saveUpdate')->assertSee('Ama Owusu marked this done at 10:00');
    expect(ActivityUpdate::count())->toBe(1);

    // After reading the warning, they can still save.
    $form->call('saveUpdate')->assertHasNoErrors();
    expect(ActivityUpdate::count())->toBe(2);
});

test('how work was left is decided by the day first, then by the order of saving', function () {
    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Pending, 'Day 28.');
    leaveUpdate($this->activity, $this->ama, '2026-12-27', ActivityStatus::Done, 'Day 27, saved later.');
    leaveUpdate($this->activity, $this->ama, '2026-12-29', ActivityStatus::Done, 'Day 29.');
    $other = Activity::create(['title' => 'Other']);
    leaveUpdate($other, $this->ama, '2026-12-28', ActivityStatus::Pending, 'Other first.');
    leaveUpdate($other, $this->ama, '2026-12-28', ActivityStatus::Done, 'Other second.');

    expect(ActivityUpdate::lastBefore('2026-12-29')->orderBy('activity_id')->pluck('remark')->all())->toBe(['Day 28.', 'Other second.'])
        ->and(ActivityUpdate::lastBefore('2026-12-28')->pluck('remark')->all())->toBe(['Day 27, saved later.'])
        ->and(ActivityUpdate::lastBefore('2026-12-27')->count())->toBe(0);
});

test('switching an activity off does not change the days before', function () {
    $admin = User::factory()->admin()->create();
    Livewire::actingAs($admin)->test(ManageActivities::class)->call('toggleActive', $this->activity->id);

    // Nobody updated it on the 20th, but it was on the list that day, so it stays there.
    Livewire::test(DailyBoard::class)->assertDontSee('Check SMS count')
        ->set('date', '2026-12-20')->assertSee('Check SMS count')
        ->set('date', '2026-12-29')->assertDontSee('Check SMS count');

    // Switched on again later, it is back on the list.
    $this->travelTo('2027-01-05 08:00:00');
    Livewire::test(ManageActivities::class)->call('toggleActive', $this->activity->id);
    Livewire::test(DailyBoard::class)->assertSee('Check SMS count');
});

test('the board points out work that was missed on the days before', function () {
    Livewire::actingAs($this->ama)->test(DailyBoard::class)->assertSee('Nobody has updated this before.');

    leaveUpdate($this->activity, $this->ama, '2026-12-24', ActivityStatus::Done, 'All good.');
    Livewire::test(DailyBoard::class)->assertSee('No update since Thu 24 Dec.');

    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Done, 'All good.');
    Livewire::test(DailyBoard::class)->assertDontSee('No update since');
});

test('the list can be filtered by status and searched', function () {
    $done = Activity::forceCreate(['title' => 'Review logs', 'is_active' => true, 'created_at' => '2026-12-01 08:00:00']);
    leaveUpdate($done, $this->ama, today()->toDateString(), ActivityStatus::Done, 'No errors.');

    $board = Livewire::actingAs($this->ama)->test(DailyBoard::class)->assertSee(['All (2)', 'Pending (1)', 'Done (1)']);
    $titles = fn (): array => $board->instance()->listed()->pluck('title')->all();

    expect($titles())->toBe([$this->activity->title, 'Review logs']); // pending first
    $board->set('show', 'pending');
    expect($titles())->toBe([$this->activity->title]);
    $board->set('show', 'done');
    expect($titles())->toBe(['Review logs']);

    $board->set('show', '')->set('search', ' LOGS');
    expect($titles())->toContain('Review logs')->not->toContain('Nothing');

    $board->set('search', 'printer')->assertSee('No activity matches.')->call('clearFilters');
    expect($titles())->toHaveCount(2);
});
