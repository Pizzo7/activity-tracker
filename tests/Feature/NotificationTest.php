<?php

use App\Actions\TellTheTeam;
use App\Livewire\Activities\ManageActivities;
use App\Livewire\DailyBoard;
use App\Livewire\NotificationBell;
use App\Livewire\Notifications;
use App\Models\Activity;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');
    $this->ama = User::factory()->create(['name' => 'Ama Owusu']);
    $this->kofi = User::factory()->create(['name' => 'Kofi Mensah']);
    $this->activity = Activity::create(['title' => 'Check backup']);

    // Someone updates the activity on the daily board.
    $this->update = fn (User $user, string $status, string $remark) => Livewire::actingAs($user)->test(DailyBoard::class)
        ->call('startUpdate', $this->activity->id)->set('status', $status)->set('remark', $remark)->call('saveUpdate')->assertHasNoErrors();
});

test('colleagues hear when work is left pending and when it is finished, but not about every update', function () {
    $switchedOff = User::factory()->create(['is_active' => false]);

    ($this->update)($this->kofi, 'done', 'First check is fine.');
    expect($this->ama->notifications()->count())->toBe(0);

    ($this->update)($this->kofi, 'pending', 'Still running.');
    $this->travel(5)->minutes();
    ($this->update)($this->kofi, 'done', 'Finished at 10:05.');

    expect($this->ama->notifications->pluck('data.heading')->all())->toBe(['Kofi Mensah finished this', 'Kofi Mensah left this pending'])
        ->and($this->kofi->notifications()->count())->toBe(0)
        ->and($switchedOff->notifications()->count())->toBe(0);
});

test('the team hears about a new activity', function () {
    Livewire::actingAs(User::factory()->admin()->create(['name' => 'Kwame Boateng']))->test(ManageActivities::class)
        ->call('create')->set('doneBy', 'everyone')->set('title', 'Check certificates')->call('save');

    expect($this->ama->notifications->sole()->data)->title->toBe('Check certificates')->heading->toBe('Kwame Boateng added this activity');
});

test('the bell counts unread notifications and opens one on the notifications page', function () {
    ($this->update)($this->kofi, 'pending', 'Still running.');
    $id = $this->ama->notifications()->sole()->id;

    Livewire::actingAs($this->ama)->test(NotificationBell::class)
        ->assertSee(['Notifications: 1 unread', 'Check backup', 'Kofi Mensah left this pending', 'Still running.'])
        ->call('open', $id)
        ->assertRedirect(route('notifications.index').'#notification-'.$id);

    expect($this->ama->unreadNotifications()->count())->toBe(0);
});

test('notifications can be read, marked as unread, deleted and cleared', function () {
    ($this->update)($this->kofi, 'pending', 'Still running.');
    ($this->update)($this->kofi, 'done', 'Finished.');
    $id = $this->ama->notifications()->first()->id;

    $page = Livewire::actingAs($this->ama)->test(Notifications::class)->assertSee('Unread (2)');
    $page->call('toggleRead', $id)->assertSee('Unread (1)')->call('toggleRead', $id)->assertSee('Unread (2)');
    $page->call('markAllAsRead')->call('show', true)->assertSee('You have read everything.');
    $page->call('show', false)->call('delete', $id);
    expect($this->ama->notifications()->count())->toBe(1);

    $page->call('clear')->assertSee('No notifications yet.');

    // The updates themselves are never deleted.
    expect($this->activity->updates()->count())->toBe(2);
});

test('nobody can touch the notifications of someone else', function (string $action) {
    ($this->update)($this->kofi, 'pending', 'Still running.');
    $id = $this->ama->notifications()->sole()->id;

    Livewire::actingAs($this->kofi)->test(Notifications::class)->call($action, $id)->assertNotFound();

    expect($this->ama->unreadNotifications()->count())->toBe(1);
})->with(['toggleRead', 'delete']);

test('old notifications disappear by themselves', function () {
    ($this->update)($this->kofi, 'pending', 'Still running.');

    $this->travel(TellTheTeam::DAYS_KEPT + 1)->days();
    ($this->update)($this->kofi, 'pending', 'A new problem.');

    expect($this->ama->notifications()->sole()->data['remark'])->toBe('A new problem.');
});

test('finishing yesterday does not say that the work of today is finished', function () {
    ($this->update)($this->kofi, 'pending', 'Not today.');

    $yesterday = $this->activity->updates()->create(['user_id' => $this->kofi->id, 'work_date' => '2026-12-28', 'status' => 'done']);
    app(TellTheTeam::class)->aboutUpdate($yesterday->refresh());

    expect($this->ama->notifications()->count())->toBe(1);
});
