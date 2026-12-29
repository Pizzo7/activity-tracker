<?php

use App\Livewire\ChangeLog;
use App\Livewire\Staff\ManageJobTitles;
use App\Models\AdminChange;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');
    $this->admin = User::factory()->admin()->create(['name' => 'Kwame Boateng']);
    $other = User::factory()->admin()->create(['name' => 'Efua Sarpong']);

    $add = fn (User $admin, string $area, string $description, string $when) => AdminChange::forceCreate([
        'user_id' => $admin->id, 'area' => $area, 'description' => $description, 'created_at' => $when,
    ]);

    $add($other, 'activities', 'Added "Check backup"', '2026-12-20 09:00:00');
    $add($this->admin, 'staff', 'Switched off Ama Owusu', '2026-12-28 23:30:00');
});

test('admins see every change of every admin, newest first', function () {
    Livewire::actingAs($this->admin)->test(ManageJobTitles::class)->call('create')->set('name', 'Data Scientist')->call('save');

    $this->get(route('change-log'))->assertOk()->assertSeeInOrder([
        '3 changes', 'Added the job title "Data Scientist"', 'Switched off Ama Owusu', 'Added "Check backup"', 'Efua Sarpong',
    ]);
});

test('the change log can be searched and filtered', function () {
    $log = Livewire::actingAs($this->admin)->test(ChangeLog::class);
    $found = fn (): array => $log->instance()->changes()->pluck('description')->all();

    $log->set('search', 'efua');
    expect($found())->toBe(['Added "Check backup"']);

    $log->call('clearFilters')->set('area', 'staff');
    expect($found())->toBe(['Switched off Ama Owusu']);

    // Both dates are included, up to the last minute of the day.
    $log->call('clearFilters')->set('from', '2026-12-28')->set('to', '2026-12-28');
    expect($found())->toBe(['Switched off Ama Owusu']);

    $log->set('from', 'not a date')->set('to', '');
    expect($found())->toHaveCount(2);
});

test('support staff cannot see the change log', function () {
    $ama = User::factory()->create();

    $this->actingAs($ama)->get(route('change-log'))->assertForbidden();
    $this->get(route('dashboard'))->assertDontSee(route('change-log'));
});
