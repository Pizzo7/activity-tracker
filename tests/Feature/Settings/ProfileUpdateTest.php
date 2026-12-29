<?php

use App\Livewire\Settings\Profile;
use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk();
});

test('staff can update their own phone number', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('phone', '024 000 0002')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->refresh()->phone)->toBe('024 000 0002');
});

test('staff cannot change their own name, because it shows who did the work', function () {
    $user = User::factory()->create(['name' => 'Ama Owusu']);

    expect(property_exists(Profile::class, 'name'))->toBeFalse();
    Livewire::actingAs($user)->test(Profile::class)->assertSee('Ama Owusu')->set('phone', '020')->call('save');

    expect($user->refresh()->name)->toBe('Ama Owusu');
});

test('a phone number is required', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Profile::class)
        ->set('phone', '')
        ->call('save')
        ->assertHasErrors('phone');
});
