<?php

use App\Livewire\Activities\ShowActivity;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');

    $this->admin = User::factory()->admin()->create(['name' => 'Kwame Boateng']);
    $this->ama = User::factory()->create([
        'name' => 'Ama Owusu', 'staff_id' => 'AS-0002', 'phone' => '024 000 0002', 'job_title_id' => jobTitle('System Analyst'),
    ]);
    $this->activity = Activity::forceCreate([
        'title' => 'Review logs', 'description' => 'Read the logs of the last 24 hours.', 'job_title_id' => jobTitle('System Analyst'),
        'is_active' => true, 'created_by' => $this->admin->id, 'created_at' => '2026-12-01 08:00:00',
    ]);
});

function updateOn(Activity $activity, User $user, string $day, string $status = 'done', ?string $remark = null): ActivityUpdate
{
    return ActivityUpdate::create(['activity_id' => $activity->id, 'user_id' => $user->id, 'work_date' => $day, 'status' => $status, 'remark' => $remark]);
}

test('the details page shows everything about an activity', function () {
    updateOn($this->activity, $this->ama, '2026-12-28', 'pending', 'Waiting for the vendor.');
    updateOn($this->activity, $this->ama, '2026-12-29', 'done', 'No errors.');

    $this->actingAs($this->ama)->get(route('activities.show', $this->activity))->assertOk()->assertSee([
        'Review logs', 'Read the logs of the last 24 hours.', 'System Analyst', '1 Dec 2026 by Kwame Boateng', 'Switched on',
        'Tue 29 Dec 2026', 'No errors.', 'Ama Owusu', 'AS-0002', '024 000 0002',
        'Mon 28 Dec 2026', 'Waiting for the vendor.',
    ]);

    expect(Livewire::test(ShowActivity::class, ['activity' => $this->activity->id])->instance()->totals())
        ->toBe(['Updates' => 2, 'Marked done' => 1, 'Marked pending' => 1, 'People' => 1]);
});

test('nobody can open the details of another job title', function () {
    $kofi = User::factory()->create(['job_title_id' => jobTitle('Platform Engineer')]);

    $this->actingAs($kofi)->get(route('activities.show', $this->activity))->assertNotFound();
    $this->actingAs($this->admin)->get(route('activities.show', $this->activity))->assertOk();
});

test('a link to one update opens the page of the history that holds it', function () {
    $updates = collect(range(1, 25))->map(fn (int $day) => updateOn($this->activity, $this->ama, sprintf('2026-12-%02d', $day), remark: "Day {$day}."));

    // Newest first, ten on a page: day 25 to 16, day 15 to 6, day 5 to 1.
    foreach ([25 => 1, 16 => 1, 15 => 2, 1 => 3] as $day => $page) {
        $details = Livewire::actingAs($this->ama)->withQueryParams(['update' => $updates[$day - 1]->id])
            ->test(ShowActivity::class, ['activity' => $this->activity->id])
            ->assertSee("Day {$day}.");

        expect($details->instance()->getPage())->toBe($page);
    }
});

test('the tables lead to the details page', function () {
    $update = updateOn($this->activity, $this->ama, '2026-12-29');
    $details = route('activities.show', $this->activity);
    $atUpdate = route('activities.show', ['activity' => $this->activity, 'update' => $update->id]).'#update-'.$update->id;

    $this->actingAs($this->admin);
    $this->get(route('activities.index'))->assertSee($details);
    $this->get(route('board'))->assertSee([$details, $atUpdate]);
    $this->get(route('reports.index'))->assertSee($atUpdate);
});

test('the back arrow leads to the list the person came from', function () {
    $details = route('activities.show', $this->activity);
    $report = route('reports.index', ['search' => 'logs']);
    $backFrom = fn (string $referer): string => Livewire::actingAs($this->ama)->withHeaders(['referer' => $referer])
        ->test(ShowActivity::class, ['activity' => $this->activity->id])->get('backTo');

    expect($backFrom($report))->toBe($report)
        // Another site must never be behind the arrow.
        ->and($backFrom('https://example.org/page'))->toBe(route('board'));

    $this->actingAs($this->ama)->get($details, ['referer' => $details.'?update=1'])->assertOk()->assertSee('aria-label="Back"', escape: false);
});
