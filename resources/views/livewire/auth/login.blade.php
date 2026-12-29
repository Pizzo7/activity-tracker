<x-layouts::auth title="Sign in">
    <x-auth-header :title="config('app.name')" description="Sign in to access your dashboard and manage daily activities." />

    {{-- Messages, for example after a password reset --}}
    <x-auth-session-status class="mt-4 text-center" :status="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="login-form" data-loading-text="Signing you in">
        @csrf

        <flux:input name="email" label="Email address" placeholder="Email Address" type="email" icon="envelope" icon:variant="outline" :value="old('email')" required autofocus autocomplete="email" />
        <flux:input name="password" label="Password" placeholder="Password" type="password" icon="lock-closed" required autocomplete="current-password" viewable />

        <div class="login-row">
            <flux:checkbox name="remember" label="Remember Me" :checked="old('remember')" />
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="login-link" wire:navigate>Forgot Password?</a>
            @else
                {{-- No email service is set up, so we do not promise an email. --}}
                <span class="text-end">Forgot password? Ask your admin.</span>
            @endif
        </div>

        <flux:button variant="primary" type="submit" icon:trailing="arrow-right" data-test="login-button">Sign In</flux:button>
    </form>

    <p class="login-divider">or</p>
    <p class="login-note">
        <flux:icon.shield-check variant="solid" />
        Secure. Reliable. Built for Productivity.
    </p>
</x-layouts::auth>
