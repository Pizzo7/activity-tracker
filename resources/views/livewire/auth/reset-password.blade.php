@php($passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString())

<x-layouts::auth title="Choose a new password">
    <div class="flex flex-col gap-7">
        <x-auth-header title="Choose a new password" description="You will use it the next time you log in." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <flux:input name="email" label="Email address" type="email" icon="envelope" :value="request('email')" required autocomplete="email" />
            <flux:input name="password" label="New password" type="password" icon="lock-closed" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />
            <flux:input name="password_confirmation" label="New password again" type="password" icon="lock-closed" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />

            <flux:button type="submit" variant="primary" class="w-full" data-test="reset-password-button">Save new password</flux:button>
        </form>
    </div>
</x-layouts::auth>
