<x-layouts::auth title="Forgot password">
    <div class="flex flex-col gap-7">
        <x-auth-header title="Forgot your password?" description="Enter your email and we will send you a link to choose a new one." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input name="email" label="Email address" type="email" icon="envelope" :value="old('email')" required autofocus autocomplete="email" />

            <flux:button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">Send the link</flux:button>
        </form>

        <p class="text-center text-sm">
            <flux:link :href="route('login')" variant="subtle" wire:navigate>Back to log in</flux:link>
        </p>
    </div>
</x-layouts::auth>
