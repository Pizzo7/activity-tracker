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

test('an admin can add a person, who can then log in', function () {
    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('create')
        ->set('name', 'Esi Addo')
        ->set('email', 'Esi@Example.com')
        ->set('staffId', 'AS-0010')
        ->set('phone', '024 000 0010')
        ->set('jobTitle', 'Support Analyst')
        ->set('password', 'first-password')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Esi Addo');

    auth()->logout();

    $this->post(route('login.store'), ['email' => 'esi@example.com', 'password' => 'first-password']);

    $this->assertAuthenticatedAs(User::firstWhere('email', 'esi@example.com'));
    $this->get(route('dashboard'))->assertOk();
});

test('email and staff ID must be unique, and a new person needs a password', function () {
    User::factory()->create(['email' => 'ama@example.com', 'staff_id' => 'AS-0002']);

    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('create')
        ->set('email', 'ama@example.com')
        ->set('staffId', 'AS-0002')
        ->call('save')
        ->assertHasErrors(['email' => 'unique', 'staffId' => 'unique', 'password' => 'required']);
});

test('editing a person without a new password keeps the old one', function () {
    $ama = User::factory()->create(['staff_id' => 'AS-0002', 'phone' => '024 000 0002', 'job_title' => 'Analyst']);

    Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('edit', $ama->id)
        ->set('jobTitle', 'Senior Analyst')
        ->call('save')
        ->assertHasNoErrors();

    expect($ama->refresh()->job_title)->toBe('Senior Analyst')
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
    $this->admin->update(['staff_id' => 'AS-0001', 'phone' => '024 000 0001', 'job_title' => 'Team Lead']);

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
    $ama = User::factory()->create(['name' => 'Ama Owusu', 'staff_id' => 'AS-2', 'phone' => '020', 'job_title' => 'Analyst']);

    $page = Livewire::actingAs($admin)->test(ManageStaff::class);
    $page->call('edit', $ama->id)->set('role', 'admin')->set('phone', '021')->set('password', 'Secret-word-123')->call('save')->assertHasNoErrors();
    $page->call('toggleActive', $ama->id);

    expect(AdminChange::orderBy('id')->pluck('description')->all())->toBe([
        'Changed the phone, role and password of Ama Owusu',
        'Switched off Ama Owusu',
    ]);
});

test('extra spaces around the details are removed, so a staff ID cannot be used twice', function () {
    User::factory()->create(['staff_id' => 'AS-0002']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ManageStaff::class)
        ->call('create')
        ->set('name', ' New Person ')->set('email', 'new@example.com')->set('phone', '020')->set('jobTitle', 'Analyst')->set('password', 'Password-123456')
        ->set('staffId', ' AS-0002 ')
        ->call('save')
        ->assertHasErrors('staffId')
        ->set('staffId', ' AS-0003 ')
        ->call('save')
        ->assertHasNoErrors();

    expect(User::firstWhere('email', 'new@example.com'))->staff_id->toBe('AS-0003')->name->toBe('New Person');
});
