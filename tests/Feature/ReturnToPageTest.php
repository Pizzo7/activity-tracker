<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

function signIn(User $person): TestResponse
{
    return test()->post(route('login.store'), ['email' => $person->email, 'password' => 'password']);
}

test('after logging out and in again, a person is back on the page they left', function (string $page) {
    $admin = User::factory()->admin()->create();
    signIn($admin);

    $this->from($page)->post(route('logout'))->assertRedirect(route('login'));

    signIn($admin)->assertRedirect(url($page));
})->with(['/staff', '/board?date=2026-12-28', '/settings/appearance']);

test('after a session ends, a person is back on the page they wanted', function () {
    $this->get('/reports?person=2')->assertRedirect(route('login'));

    signIn(User::factory()->create())->assertRedirect(url('/reports?person=2'));
});

test('someone else on the same computer never lands on a page they may not open', function () {
    signIn(User::factory()->admin()->create());
    $this->from('/staff')->post(route('logout'));

    signIn(User::factory()->create())->assertRedirect(route('dashboard'));
});

test('a login never leads to another site', function () {
    signIn(User::factory()->create());
    $this->from('https://evil.example/board')->post(route('logout'));

    signIn(User::factory()->create())->assertRedirect(route('dashboard'));
});

test('a normal first login opens the dashboard', function () {
    $this->get(route('login'));

    signIn(User::factory()->create())->assertRedirect(route('dashboard'));
});
