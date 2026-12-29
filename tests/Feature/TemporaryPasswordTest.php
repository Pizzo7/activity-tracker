<?php

use App\Livewire\Auth\ChoosePassword;
use App\Livewire\Staff\ManageStaff;
use App\Models\User;
use App\Notifications\TemporaryPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();

    // Add a person the way an admin does it on the Staff page.
    $this->addPerson = fn () => Livewire::actingAs($this->admin)
        ->test(ManageStaff::class)
        ->call('create')
        ->set('name', 'Esi Addo')->set('email', 'Esi@Example.com')->set('staffId', 'AS-0010')
        ->set('phone', '024 000 0010')->set('jobTitleId', jobTitle('Support Analyst'))
        ->call('save')
        ->assertHasNoErrors();

    $this->withTemporaryPassword = function (): User {
        $user = User::factory()->create();
        $user->useTemporaryPassword();
        $user->save();

        return $user;
    };
});

test('a new person gets their login details by email and chooses their own password', function () {
    Notification::fake();
    ($this->addPerson)()->assertSet('showTemporaryPassword', false);

    // Read the password from the email, as the person would.
    $esi = User::firstWhere('email', 'esi@example.com');
    $password = null;
    Notification::assertSentTo($esi, function (TemporaryPassword $notification) use ($esi, &$password) {
        $email = $notification->toMail($esi);
        $html = (string) $email->render();
        preg_match('/Temporary password\s+(\w+)/', strip_tags($html), $found);
        $password = $found[1];

        expect($html)
            ->toContain('href="'.route('login').'"')
            ->toContain(asset('images/email-banner.jpg'));

        return $email->subject === 'Your '.config('app.name').' account';
    });

    Auth::logout();
    $this->post(route('login.store'), ['email' => 'esi@example.com', 'password' => $password]);
    $this->assertAuthenticatedAs($esi);

    // Every page leads to "Choose your password" until it is done.
    $this->get(route('reports.index'))->assertRedirect(route('password.choose'));
    $this->get(route('profile.edit'))->assertRedirect(route('password.choose'));
    $this->get(route('password.choose'))->assertOk()->assertSee('Choose your password');

    Livewire::test(ChoosePassword::class)
        ->set('password', $password)->set('password_confirmation', $password)
        ->call('save')
        ->assertHasErrors('password') // the temporary one is not allowed again
        ->set('password', 'my-own-password')->set('password_confirmation', 'my-own-password')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSessionHas('success');

    expect($esi->refresh()->hasTemporaryPassword())->toBeFalse()
        ->and(Hash::check('my-own-password', $esi->password))->toBeTrue();
    $this->flushSession()->actingAs($esi)->get(route('dashboard'))->assertOk();
});

test('when the email cannot be sent, the admin sees the password once', function () {
    Exceptions::fake();
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.port' => 1]); // nothing answers there

    $page = ($this->addPerson)()->assertSet('showTemporaryPassword', true)->assertSee('We could not send the email');

    expect(Hash::check($page->get('temporaryPassword'), User::firstWhere('email', 'esi@example.com')->password))->toBeTrue();
    $page->call('closeTemporaryPassword')->assertSet('temporaryPassword', null);
});

test('without an email service the password is shown to the admin and never written to the log', function () {
    config(['mail.default' => 'log']);
    Notification::fake();

    ($this->addPerson)()->assertSet('showTemporaryPassword', true);

    Notification::assertNothingSent();
});

test('an admin can send a new password, but not to themselves', function () {
    Notification::fake();
    $ama = User::factory()->create();

    $page = Livewire::actingAs($this->admin)->test(ManageStaff::class);
    $page->call('resetPassword', $ama->id);
    $page->call('resetPassword', $this->admin->id)->assertForbidden();

    Notification::assertSentTo($ama, TemporaryPassword::class);
    Notification::assertNotSentTo($this->admin, TemporaryPassword::class);
    expect(Hash::check('password', $ama->refresh()->password))->toBeFalse();
});

test('a temporary password stops working after three days', function () {
    $user = ($this->withTemporaryPassword)();

    $this->travel(User::TEMPORARY_PASSWORD_DAYS)->days();
    $this->travel(1)->minutes();

    $this->actingAs($user)->get(route('password.choose'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('the page is only for people with a temporary password', function () {
    $this->get(route('password.choose'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get(route('password.choose'))->assertRedirect(route('dashboard'));

    // A page that was left open cannot be used to change the password again.
    $user = ($this->withTemporaryPassword)();
    $page = Livewire::actingAs($user)->test(ChoosePassword::class);
    $user->useOwnPassword('my-own-password');
    $user->save();

    $page->set('password', 'other-password')->set('password_confirmation', 'other-password')
        ->call('save')
        ->assertForbidden();
});
