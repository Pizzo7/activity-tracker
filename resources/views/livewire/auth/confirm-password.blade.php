<x-layouts::auth title="Confirm password">
    <x-auth-header title="Is it still you?" description="Enter your password to open your security settings." />

    <form method="POST" action="{{ route('password.confirm.store') }}" class="login-form">
        @csrf

        <flux:input name="password" label="Password" placeholder="Password" type="password" icon="lock-closed" required autofocus autocomplete="current-password" viewable />

        <flux:button variant="primary" type="submit" data-test="confirm-password-button">Continue</flux:button>
    </form>

    <p class="mt-6 text-center">
        <a href="{{ route('dashboard') }}" class="login-link">Back to the daily board</a>
    </p>
</x-layouts::auth>
