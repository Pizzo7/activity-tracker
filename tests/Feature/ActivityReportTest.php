<?php

use App\Enums\ActivityStatus;
use App\Livewire\Reports\ActivityReport;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');

    $this->ama = User::factory()->create(['name' => 'Ama Owusu', 'staff_id' => 'AS-0002']);
    $this->kofi = User::factory()->create(['name' => 'Kofi Mensah', 'staff_id' => 'AS-0003']);

    $this->sms = Activity::create(['title' => 'Check SMS count', 'is_active' => true]);
    $this->logs = Activity::create(['title' => 'Review logs', 'is_active' => true]);

    $rows = [
        [$this->sms, $this->ama, '2026-12-01', ActivityStatus::Done, 'First of the month'],
        [$this->sms, $this->ama, '2026-12-20', ActivityStatus::Pending, 'Waiting for export'],
        [$this->logs, $this->kofi, '2026-12-29', ActivityStatus::Done, 'No errors found'],
    ];

    foreach ($rows as [$activity, $user, $date, $status, $remark]) {
        ActivityUpdate::create([
            'activity_id' => $activity->id, 'user_id' => $user->id,
            'work_date' => $date, 'status' => $status, 'remark' => $remark,
        ]);
    }
});

test('guests cannot see reports', function () {
    $this->get(route('reports.index'))->assertRedirect(route('login'));
});

test('support staff can open the report, which starts with the last 7 days', function () {
    $this->actingAs($this->ama)->get(route('reports.index'))->assertOk();

    Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->assertSee('No errors found')
        ->assertDontSee('Waiting for export');
});

test('a custom period includes both the first and the last day', function () {
    Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->set('from', '2026-12-01')
        ->set('to', '2026-12-20')
        ->assertSee(['First of the month', 'Waiting for export'])
        ->assertDontSee('No errors found');
});

test('results can be narrowed by person, activity and status', function () {
    $report = Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->set('from', '2026-12-01');

    $report->set('person', (string) $this->kofi->id)
        ->assertSee('No errors found')
        ->assertDontSee('First of the month');

    $report->set('person', '')->set('activity', (string) $this->sms->id)
        ->assertSee('First of the month')
        ->assertDontSee('No errors found');

    $report->set('status', 'pending')
        ->assertSee('Waiting for export')
        ->assertDontSee('First of the month');
});

test('quick periods set the dates, and filters can be cleared', function () {
    Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->call('choosePeriod', 'This month')
        ->assertSet('from', '2026-12-01')
        ->assertSet('to', '2026-12-29')
        ->set('status', 'pending')
        ->call('clearFilters')
        ->assertSet('status', '')
        ->assertSee(['First of the month', 'Waiting for export', 'No errors found']);
});

test('wrong dates show a message instead of an error', function () {
    Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->set('from', '2026-12-30')
        ->set('to', '2026-12-01')
        ->assertSee('The start date must be before the end date.')
        ->set('from', '')
        ->assertSee('Choose a start date and an end date.');
});

test('the download holds the same results and makes formulas harmless', function () {
    ActivityUpdate::create([
        'activity_id' => $this->logs->id, 'user_id' => $this->ama->id,
        'work_date' => '2026-12-29', 'status' => ActivityStatus::Done, 'remark' => '=1+1',
    ]);

    $report = Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->call('export')
        ->assertFileDownloaded('activity-report-2026-12-23-to-2026-12-29.csv');

    $csv = base64_decode($report->effects['download']['content']);

    expect($csv)->toContain('No errors found', 'Kofi Mensah', 'AS-0003', "'=1+1")
        ->not->toContain('Waiting for export');
});

test('the report lists the days when nobody updated an activity', function () {
    ActivityUpdate::query()->delete();
    Activity::query()->delete();
    $backup = Activity::forceCreate(['title' => 'Check backup', 'is_active' => true, 'created_at' => '2026-12-26 08:00:00']);
    ActivityUpdate::create(['activity_id' => $backup->id, 'user_id' => $this->ama->id, 'work_date' => '2026-12-27', 'status' => 'done']);
    Activity::forceCreate(['title' => 'Old job', 'is_active' => false, 'switched_off_at' => '2026-12-27 09:00:00', 'created_at' => '2026-12-26 08:00:00']);

    $report = Livewire::actingAs($this->ama)->test(ActivityReport::class)->set('from', '2026-12-20')->set('to', '2026-12-29');

    // Not before it was added, not after it was switched off, and not today, because today is not over.
    expect($report->get('missed'))->toBe([
        ['title' => 'Check backup', 'days' => ['2026-12-28', '2026-12-26']],
        ['title' => 'Old job', 'days' => ['2026-12-26']],
    ]);
    $report->assertSee(['Days without an update', '2 days']);

    // Asking about one person or one status is about their updates, so the list is not shown.
    $report->set('person', (string) $this->ama->id)->assertDontSee('Days without an update');
});

test('results can be searched by remark, activity, name and staff ID', function (string $words, string $found, string $hidden) {
    Livewire::actingAs($this->ama)
        ->test(ActivityReport::class)
        ->set('from', '2026-12-01')
        ->set('search', $words)
        ->assertSee($found)
        ->assertDontSee($hidden);
})->with([
    'a remark' => ['waiting for', 'Waiting for export', 'No errors found'],
    'an activity' => ['review', 'No errors found', 'Waiting for export'],
    'a name' => ['mensah', 'No errors found', 'Waiting for export'],
    'a staff ID' => ['AS-0002', 'Waiting for export', 'No errors found'],
]);
