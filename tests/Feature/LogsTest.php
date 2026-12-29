<?php

use App\Livewire\DailyBoard;
use App\Livewire\Logs;
use App\Livewire\Reports\ActivityReport;
use App\Livewire\Settings\Profile;
use App\Livewire\Staff\ManageJobTitles;
use App\Models\Activity;
use App\Models\LogEntry;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');
    $this->admin = User::factory()->admin()->create(['name' => 'Kwame Boateng']);
    $this->ama = User::factory()->create(['name' => 'Ama Owusu', 'email' => 'ama@example.com', 'staff_id' => 'AS-0002', 'phone' => '020']);
});

/**
 * What the logs say, newest first, without any filter.
 */
function logTexts(): array
{
    return LogEntry::orderByDesc('id')->pluck('description')->all();
}

test('the logs show the work, the changes by admins and the accounts in one list, newest first', function () {
    $activity = Activity::create(['title' => 'Check backup']);

    $this->post(route('login.store'), ['email' => 'ama@example.com', 'password' => 'password']);
    $this->travel(1)->minutes();
    Livewire::actingAs($this->ama)->test(DailyBoard::class)
        ->call('startUpdate', $activity->id)->set('status', 'pending')->set('remark', 'Still running.')->call('saveUpdate');
    $this->travel(1)->minutes();
    Livewire::actingAs($this->admin)->test(ManageJobTitles::class)->call('create')->set('name', 'Data Scientist')->call('save');

    $this->get(route('logs'))->assertOk()->assertSeeInOrder([
        '3 lines',
        'Added the job title "Data Scientist"', 'Kwame Boateng',
        'Marked "Check backup" as pending', 'Still running.', 'Ama Owusu', 'AS-0002',
        'Signed in', 'Ama Owusu',
    ]);
});

test('signing in and out, and a wrong password, are written once', function () {
    $this->post(route('login.store'), ['email' => 'ama@example.com', 'password' => 'wrong']);
    $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'wrong']); // no such person: nothing to write
    $this->post(route('login.store'), ['email' => 'ama@example.com', 'password' => 'password']);
    $this->post(route('logout'));

    expect(logTexts())->toBe(['Signed out', 'Signed in', 'Tried to sign in, but the password was wrong'])
        ->and(LogEntry::distinct()->pluck('user_id')->all())->toBe([$this->ama->id]);
});

test('changes to the own account and downloaded reports are written', function () {
    Livewire::actingAs($this->ama)->test(Profile::class)->set('phone', '024')->call('save');
    Livewire::test(ActivityReport::class)->set('from', '2026-12-01')->set('to', '2026-12-29')->call('export');

    expect(logTexts())->toBe(['Downloaded the report from 2026-12-01 to 2026-12-29 (0 updates)', 'Changed their phone number']);
});

test('the logs can be searched and filtered', function () {
    $add = fn (User $person, string $area, string $text, string $when) => LogEntry::forceCreate([
        'user_id' => $person->id, 'area' => $area, 'description' => $text, 'created_at' => $when,
    ]);
    $add($this->admin, 'activities', 'Added "Check backup"', '2026-12-20 09:00:00');
    $add($this->ama, 'accounts', 'Signed in', '2026-12-28 23:30:00');

    $logs = Livewire::actingAs($this->admin)->test(Logs::class);
    $found = fn (): array => $logs->instance()->lines()->pluck('text')->all();

    foreach ([['search', 'kwame'], ['person', (string) $this->admin->id], ['area', 'activities'], ['to', '2026-12-27']] as [$filter, $value]) {
        $logs->call('clearFilters')->set($filter, $value);
        expect($found())->toBe(['Added "Check backup"']);
    }

    // Both dates are included, up to the last minute of the day.
    $logs->call('clearFilters')->set('from', '2026-12-28')->set('to', '2026-12-28');
    expect($found())->toBe(['Signed in']);

    $logs->set('from', 'not a date')->set('to', '');
    expect($found())->toHaveCount(2);
});

test('support staff cannot see the logs', function () {
    $this->actingAs($this->ama)->get(route('logs'))->assertForbidden();
    $this->get(route('dashboard'))->assertDontSee(route('logs'));
});
