@php($passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString())

<div>
    <x-auth-header title="Choose your password" description="You signed in with a temporary password. Choose your own to continue." />

    <form wire:submit="save" class="login-form">
        <flux:input wire:model="password" label="New password" placeholder="New Password" type="password" icon="lock-closed" required autofocus autocomplete="new-password" :passwordrules="$passwordRules" viewable />
        <flux:input wire:model="password_confirmation" label="New password again" placeholder="New Password Again" type="password" icon="lock-closed" required autocomplete="new-password" :passwordrules="$passwordRules" viewable />

        @production
            <p class="text-sm text-zinc-600">At least 12 characters, with capital and small letters, a number and a symbol.</p>
        @endproduction

        <flux:button variant="primary" type="submit" data-test="choose-password-button">Save and continue</flux:button>
    </form>

    <x-logout-form class="mt-6 text-center">
        <button type="submit" class="login-link cursor-pointer">Log out</button>
    </x-logout-form>
</div>
