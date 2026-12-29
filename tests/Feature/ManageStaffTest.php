<?php

use App\Livewire\Staff\ManageStaff;
use App\Models\AdminChange;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('only admins can open the staff page', function () {
    $this->actingAs($this->admin)->get(route('staff.index'))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('staff.index'))->assertForbidden();
});

test('email and staff ID must be unique', function () {
    User::factory()->create(['email' => 'ama@example.com', 'staff_id' => 'AS-0002']);

    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('create')
        ->set('email', 'ama@example.com')
        ->set('staffId', 'AS-0002')
        ->call('save')
        ->assertHasErrors(['email' => 'unique', 'staffId' => 'unique']);
});

test('editing a person keeps their password', function () {
    $ama = User::factory()->create(['staff_id' => 'AS-0002', 'phone' => '024 000 0002', 'job_title_id' => jobTitle('Analyst')]);

    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('edit', $ama->id)
        ->set('jobTitleId', jobTitle('Senior Analyst'))
        ->call('save')
        ->assertHasNoErrors();

    expect($ama->refresh()->jobTitle->name)->toBe('Senior Analyst')
        ->and(Hash::check('password', $ama->password))->toBeTrue();
});

test('a person who is switched off is logged out and cannot come back', function () {
    $ama = User::factory()->create();

    Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('toggleActive', $ama->id);

    $this->actingAs($ama->refresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('admins cannot switch themselves off or give up their own role', function () {
    $this->admin->update(['staff_id' => 'AS-0001', 'phone' => '024 000 0001', 'job_title_id' => jobTitle('Team Lead')]);

    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('edit', $this->admin->id)
        ->set('role', User::ROLE_SUPPORT)
        ->call('save');

    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('toggleActive', $this->admin->id)
        ->assertForbidden();

    expect($this->admin->refresh()->isAdmin())->toBeTrue()
        ->and($this->admin->is_active)->toBeTrue();
});

test('changes to accounts are recorded, but never a password', function () {
    $admin = User::factory()->admin()->create();
    $ama = User::factory()->create(['name' => 'Ama Owusu', 'staff_id' => 'AS-2', 'phone' => '020', 'job_title_id' => jobTitle('Analyst')]);

    $page = Livewire::actingAs($admin)->test(ManageStaff::class);
    $page->call('edit', $ama->id)->set('role', 'admin')->set('phone', '021')->call('save')->assertHasNoErrors();
    $page->call('resetPassword', $ama->id);
    $page->call('toggleActive', $ama->id);

    expect(AdminChange::orderBy('id')->pluck('description')->all())->toBe([
        'Changed the phone and role of Ama Owusu',
        'Made a new password for Ama Owusu',
        'Switched off Ama Owusu',
    ]);
});

test('extra spaces around the details are removed, so a staff ID cannot be used twice', function () {
    User::factory()->create(['staff_id' => 'AS-0002']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ManageStaff::class)
        ->call('create')
        ->set('name', ' New Person ')->set('email', 'new@example.com')->set('phone', '020')->set('jobTitleId', jobTitle('Analyst'))
        ->set('staffId', ' AS-0002 ')
        ->call('save')
        ->assertHasErrors('staffId')
        ->set('staffId', ' AS-0003 ')
        ->call('save')
        ->assertHasNoErrors();

    expect(User::firstWhere('email', 'new@example.com'))->staff_id->toBe('AS-0003')->name->toBe('New Person');
});

test('an admin can change their own name, starting from their profile', function () {
    $this->admin->update(['name' => 'Kwame Boateng', 'staff_id' => 'AS-0001', 'phone' => '020', 'job_title_id' => jobTitle('Team Lead')]);
    $link = route('staff.index', ['edit' => $this->admin->id]);

    $this->actingAs($this->admin)->get(route('profile.edit'))->assertSee($link)->assertSee('Edit my details');
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertDontSee('Edit my details');

    Livewire::actingAs($this->admin)
        ->withQueryParams(['edit' => $this->admin->id])
        ->test(ManageStaff::class)
        ->assertSet('showForm', true)
        ->assertSet('name', 'Kwame Boateng')
        ->set('name', 'Kwame Mensah')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->admin->refresh())->name->toBe('Kwame Mensah')->isAdmin()->toBeTrue();
});
