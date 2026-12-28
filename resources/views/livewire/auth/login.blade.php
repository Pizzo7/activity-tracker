<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-7">
        <x-auth-header :title="config('app.name')" description="Log in to see and update today's activities." />

        {{-- Messages, for example after a password reset --}}
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="email"
                label="Email address"
                :value="old('email')"
                type="email"
                icon="envelope"
                required
                autofocus
                autocomplete="email"
            />

            <flux:input
                name="password"
                label="Password"
                type="password"
                icon="lock-closed"
                required
                autocomplete="current-password"
                viewable
            />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <flux:checkbox name="remember" label="Remember me" :checked="old('remember')" />

                @if (Route::has('password.request'))
                    <flux:link class="text-sm" variant="subtle" :href="route('password.request')" wire:navigate>Forgot password?</flux:link>
                @endif
            </div>

            <flux:button variant="primary" type="submit" class="mt-2 w-full" data-test="login-button">Log in</flux:button>
        </form>

        <p class="flex items-center justify-center gap-2 border-t border-zinc-200 pt-6 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
            <flux:icon.shield-check variant="solid" class="size-5 shrink-0 text-done" />
            Secure. Reliable. Built for Productivity.
        </p>
    </div>
</x-layouts::auth>
