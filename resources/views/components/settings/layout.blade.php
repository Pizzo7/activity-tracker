{{-- The frame around every settings page: the heading, the menu and a white panel for the form. --}}
@props(['heading', 'subheading' => null])

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Settings" />

    <div class="mt-8 grid items-start gap-6 md:grid-cols-[13rem_minmax(0,36rem)] md:gap-10">
        <flux:navlist aria-label="Settings">
            <flux:navlist.item icon="user" :href="route('profile.edit')" wire:navigate>Profile</flux:navlist.item>
            <flux:navlist.item icon="lock-closed" :href="route('security.edit')" wire:navigate>Security</flux:navlist.item>
            <flux:navlist.item icon="sun" :href="route('appearance.edit')" wire:navigate>Appearance</flux:navlist.item>
        </flux:navlist>

        <x-panel>
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $heading }}</h2>
            @if ($subheading)
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $subheading }}</p>
            @endif

            <div class="mt-6">
                {{ $slot }}
            </div>
        </x-panel>
    </div>
</section>
