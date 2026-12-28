<?php

use App\Livewire\Settings\Profile;
use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk();
});

test('staff can update their own name and phone', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('name', 'Ama Owusu')
        ->set('phone', '024 000 0002')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->refresh()->name)->toBe('Ama Owusu')
        ->and($user->phone)->toBe('024 000 0002');
});

test('name and phone are required', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Profile::class)
        ->set('name', '')
        ->set('phone', '')
        ->call('save')
        ->assertHasErrors(['name', 'phone']);
});
