<x-layouts::auth title="Confirm password">
    <div class="flex flex-col gap-7">
        <x-auth-header title="Is it still you?" description="Enter your password to open your security settings." />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input name="password" label="Password" type="password" icon="lock-closed" required autofocus autocomplete="current-password" viewable />

            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">Continue</flux:button>
        </form>

        <p class="text-center text-sm">
            <flux:link :href="route('dashboard')" variant="subtle">Back to the daily board</flux:link>
        </p>
    </div>
</x-layouts::auth>
