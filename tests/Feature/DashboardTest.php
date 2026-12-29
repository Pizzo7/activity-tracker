<?php

use App\Enums\ActivityStatus;
use App\Livewire\Dashboard;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');
});

test('guests are sent to the login page', function (string $page) {
    $this->get(route($page))->assertRedirect(route('login'));
})->with(['dashboard', 'board']);

test('support staff can open the dashboard and the daily board', function (string $page) {
    $this->actingAs(User::factory()->create())->get(route($page))->assertOk();
})->with(['dashboard', 'board']);

test('the dashboard counts the work, lists late work first and shows the last 7 days', function () {
    $ama = User::factory()->create(['name' => 'Ama Owusu']);
    User::factory()->create(['is_active' => false]); // switched off, so not counted

    $addActivity = fn (string $title) => Activity::forceCreate(['title' => $title, 'is_active' => true, 'created_at' => '2026-12-01 08:00:00']);
    $addUpdate = fn (Activity $activity, string $date, ActivityStatus $status, string $remark) => ActivityUpdate::create([
        'activity_id' => $activity->id, 'user_id' => $ama->id, 'work_date' => $date, 'status' => $status, 'remark' => $remark,
    ]);

    $addActivity('Check backup');
    $addUpdate($addActivity('Review logs'), '2026-12-29', ActivityStatus::Done, 'No errors.');
    $addUpdate($addActivity('Send SMS report'), '2026-12-28', ActivityStatus::Pending, 'Vendor has not replied.');

    Livewire::actingAs($ama)
        ->test(Dashboard::class)
        ->assertSeeTextInOrder([
            'Activities', '3', 'Pending', '2', '1 from earlier days', 'Done', '33%', '1 of 3 done', 'Staff', '1', '1 person updated today',
            'Needs attention', 'Send SMS report', 'Since Mon 28 Dec.', 'Vendor has not replied.', 'Check backup', 'No update yet',
            'Last 7 days', 'Today', '1 of 3', 'Mon 28 Dec', '0 of 3',
        ]);
});

test('the dashboard shows five pending activities and links to the rest', function () {
    foreach (['Pending work 1', 'Pending work 2', 'Pending work 3', 'Pending work 4', 'Pending work 5', 'Pending work 6', 'Pending work 7'] as $title) {
        Activity::forceCreate(['title' => $title, 'is_active' => true, 'created_at' => '2026-12-01 08:00:00']);
    }

    Livewire::actingAs(User::factory()->create())
        ->test(Dashboard::class)
        ->assertSee(['Pending work 1', 'Pending work 5', 'See 2 more on the daily board'])
        ->assertDontSee(['Pending work 6', 'Pending work 7']);
});
