@php($passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString())

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Security" description="Your password and how you log in." />

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-settings.section title="Password" :description="app()->isProduction() ? 'At least 12 characters, with capital and small letters, a number and a symbol.' : 'Use a long password that you do not use anywhere else.'">
            <form wire:submit="updatePassword" class="space-y-5">
                <flux:input wire:model="current_password" label="Current password" placeholder="The password you use now" type="password" required autocomplete="current-password" viewable />
                <flux:input wire:model="password" label="New password" placeholder="Type a new password" type="password" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />
                <flux:input wire:model="password_confirmation" label="New password again" placeholder="Type the new password again" type="password" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">Saving it logs you out on your other devices.</p>
                    <flux:button variant="primary" type="submit" data-test="update-password-button">Save password</flux:button>
                </div>
            </form>
        </x-settings.section>

        @if ($canManageTwoFactor)
            <x-settings.section
                title="Two-factor authentication"
                :description="$twoFactorEnabled ? 'On. You need your password and a code from your phone to log in.' : 'Off. Turn it on to also ask for a code from your phone when you log in.'"
            >
                <x-slot:action>
                    @if ($twoFactorEnabled)
                        <x-ask-first
                            question="Switch off two-factor authentication?"
                            text="After this, your password alone is enough to log in. Your account is less safe."
                            yes="Yes, switch off"
                            run="disable()"
                        >
                            <flux:button>Disable 2FA</flux:button>
                        </x-ask-first>
                    @else
                        <flux:button wire:click="enable">Enable 2FA</flux:button>
                    @endif
                </x-slot:action>

                @if ($twoFactorEnabled)
                    <livewire:settings.two-factor.recovery-codes :$requiresConfirmation />
                @else
                    <ol class="list-decimal space-y-2 ps-5 text-sm text-zinc-600 dark:text-zinc-300">
                        <li>Install an authenticator app on your phone, such as Google Authenticator.</li>
                        <li>Click "Enable 2FA" and scan the picture with the app.</li>
                        <li>When you log in, type the 6 numbers that the app shows.</li>
                    </ol>
                @endif
            </x-settings.section>
        @endif

        @if ($canManageTwoFactor)
            @include('livewire.settings.two-factor.setup-window')
        @endif
    </div>
</section>
