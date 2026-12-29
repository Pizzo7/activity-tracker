@php($passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString())

<x-layouts::auth title="Choose a new password">
    <x-auth-header title="Choose a new password" description="You will use it the next time you sign in." />

    <x-auth-session-status class="mt-4 text-center" :status="session('status')" />

    <form method="POST" action="{{ route('password.update') }}" class="login-form">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <flux:input name="email" label="Email address" placeholder="Email Address" type="email" icon="envelope" icon:variant="outline" :value="request('email')" required autocomplete="email" />
        <flux:input name="password" label="New password" placeholder="New Password" type="password" icon="lock-closed" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />
        <flux:input name="password_confirmation" label="New password again" placeholder="New Password Again" type="password" icon="lock-closed" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />

        <flux:button variant="primary" type="submit" data-test="reset-password-button">Save new password</flux:button>
    </form>
</x-layouts::auth>
