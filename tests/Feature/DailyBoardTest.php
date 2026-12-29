<?php

use App\Enums\ActivityStatus;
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

test('the summary counts pending, carried over and finished work, and the staff', function () {
    $finished = Activity::forceCreate(['title' => 'Review logs', 'is_active' => true, 'created_at' => '2026-12-01 08:00:00']);
    User::factory()->create(['is_active' => false]); // switched off, so not counted

    leaveUpdate($this->activity, $this->ama, '2026-12-28', ActivityStatus::Pending, 'Vendor has not replied.');
    leaveUpdate($finished, $this->ama, '2026-12-29', ActivityStatus::Done, 'No errors.');

    Livewire::actingAs($this->ama)
        ->test(DailyBoard::class)
        ->assertSeeTextInOrder(['Activities', '2', 'Pending', '1', '1 from earlier days', 'Done', '50%', '1 of 2 done', 'Staff', '1', '1 made updates today'])
        // The list can show another day, but the summary stays on today.
        ->set('date', '2026-12-28')
        ->assertSeeTextInOrder(['50%', '1 of 2 done', 'Monday 28 December: 0 of 2 done']);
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
