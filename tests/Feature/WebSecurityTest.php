<?php

use App\Http\Middleware\EndIdleSession;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('a password reset link always goes to our own address, even when the request lies about it', function (array $headers, string $url) {
    Notification::fake();
    config(['app.url' => 'https://tracker.example']);
    $this->app->detectEnvironment(fn () => 'production');
    (new AppServiceProvider($this->app))->boot();
    $person = User::factory()->create();

    $this->withoutMiddleware(PreventRequestForgery::class)->withHeaders($headers)->post($url, ['email' => $person->email]);

    Notification::assertSentTo($person, ResetPassword::class, function (ResetPassword $email) use ($person) {
        expect($email->toMail($person)->actionUrl)->toStartWith('https://tracker.example/reset-password/');

        return true;
    });
})->with([
    'a false Host' => [[], 'http://evil.example/forgot-password'],
    'a false forwarded host' => [['X-Forwarded-Host' => 'evil.example'], '/forgot-password'],
]);

test('changing a password logs out every other device', function () {
    $person = User::factory()->create();
    $this->post(route('login.store'), ['email' => $person->email, 'password' => 'password']);
    $this->get(route('dashboard'))->assertOk();
    $this->app['auth']->forgetGuards();
    $this->get(route('dashboard'))->assertOk();

    // The password is changed somewhere else, for example by an admin or a reset link.
    User::find($person->id)->update(['password' => 'Another-password-1']);
    $this->app['auth']->forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('pages tell the browser how to protect them', function () {
    $this->get(route('login'))
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeaderMissing('Strict-Transport-Security');

    expect($this->get(route('login'))->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");

    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
});

test('a live site without email says so, instead of promising a link', function () {
    $this->get(route('password.request'))->assertSee('Send the link');

    $this->app->detectEnvironment(fn () => 'production');
    config(['mail.default' => 'log']);
    $this->get(route('password.request'))->assertSee('does not send email')->assertDontSee('Send the link');

    config(['mail.default' => 'smtp']);
    $this->get(route('password.request'))->assertSee('Send the link');
});

test('a page that only refreshes itself does not keep someone logged in', function () {
    $person = User::factory()->create();
    $refresh = ['components' => [['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => 'refreshBoard', 'params' => []], ['method' => 'refreshBell', 'params' => []]]]]];
    $middleware = new EndIdleSession;
    $send = function (string $url, array $data = []) use ($middleware, $person) {
        $request = Request::create($url, $data === [] ? 'GET' : 'POST', $data);
        $request->headers->add($data === [] ? [] : ['X-Livewire' => '1']);
        $request->setLaravelSession($this->app['session.store']);
        $request->setUserResolver(fn () => $person);

        return $middleware->handle($request, fn () => new Response('ok'));
    };

    $this->travelTo('2026-12-29 08:00:00');
    expect($send('/board')->getContent())->toBe('ok');

    $this->travelTo('2026-12-29 09:59:00');
    expect($send('/livewire/update', $refresh)->getContent())->toBe('ok');

    $this->travelTo('2026-12-29 10:01:00');
    expect(fn () => $send('/livewire/update', $refresh))->toThrow(HttpException::class);
});

test('real work keeps someone logged in', function () {
    $person = User::factory()->create();
    $this->travelTo('2026-12-29 08:00:00');
    $this->post(route('login.store'), ['email' => $person->email, 'password' => 'password']);

    foreach (['09:30', '11:00', '12:30'] as $time) {
        $this->travelTo("2026-12-29 {$time}:00");
        $this->get(route('board'))->assertOk();
    }

    $this->travelTo('2026-12-29 15:00:00');
    $this->get(route('board'))->assertRedirect();
});

test('asking for a reset link does not reveal who has an account', function () {
    $person = User::factory()->create();

    foreach (['nobody@example.com', $person->email, $person->email] as $email) {
        $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'If this email has an account, we have sent it a link.');
    }
});
