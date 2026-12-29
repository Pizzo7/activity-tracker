<x-layouts::auth title="Forgot password">
    <x-auth-header title="Forgot your password?" description="Enter your email and we will send you a link to choose a new one." />

    <x-auth-session-status class="mt-4 text-center" :status="session('status')" />

    @if (config('mail.default') === 'log' && ! app()->environment('local', 'testing'))
        {{-- Without an email service nothing would arrive, so we do not promise a link. --}}
        <p role="status" class="mt-6 rounded-lg bg-pending/15 px-4 py-3 text-center text-pending-ink">This site does not send email yet. Ask an admin to set a new password for you.</p>
    @else
        <form method="POST" action="{{ route('password.email') }}" class="login-form">
            @csrf

            <flux:input name="email" label="Email address" placeholder="Email Address" type="email" icon="envelope" icon:variant="outline" :value="old('email')" required autofocus autocomplete="email" />

            <flux:button variant="primary" type="submit" data-test="email-password-reset-link-button">Send the link</flux:button>
        </form>
    @endif

    <p class="mt-6 text-center">
        <a href="{{ route('login') }}" class="login-link" wire:navigate>Back to sign in</a>
    </p>
</x-layouts::auth>
