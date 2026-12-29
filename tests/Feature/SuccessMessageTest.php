<?php

use App\Livewire\Activities\ManageActivities;
use App\Livewire\DailyBoard;
use App\Livewire\Reports\ActivityReport;
use App\Livewire\Settings\Profile;
use App\Models\Activity;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

// The heading and the text of the message that the page shows after an action.
function successMessage(Testable $page): string
{
    $toast = collect($page->effects['dispatches'] ?? [])->firstWhere('name', 'toast-show')['params'] ?? [];

    return ($toast['slots']['heading'] ?? '').': '.($toast['slots']['text'] ?? '');
}

test('every action says what happened and to what', function () {
    $this->actingAs(User::factory()->admin()->create());

    $activities = Livewire::test(ManageActivities::class)->call('create')->set('doneBy', 'everyone')->set('title', 'Check backup')->call('save');
    expect(successMessage($activities))->toBe('Activity added: "Check backup" is now on the daily board.');

    $activity = Activity::sole();

    $board = Livewire::test(DailyBoard::class)->call('startUpdate', $activity->id)->set('remark', 'Still running.')->set('status', 'pending')->call('saveUpdate');
    expect(successMessage($board))->toBe('Update saved: Check backup is now marked pending.');

    $activities->call('toggleActive', $activity->id);
    expect(successMessage($activities))->toBe('Activity switched off: "Check backup" stays on the daily board until its pending work is done.');

    $profile = Livewire::test(Profile::class)->set('phone', '024 123 4567')->call('save');
    expect(successMessage($profile))->toBe('Phone number saved: Colleagues now see 024 123 4567 next to your updates.');

    $report = Livewire::test(ActivityReport::class)->call('export');
    expect(successMessage($report))->toBe('Report ready: 1 update in your download. It opens in Excel.');
});
