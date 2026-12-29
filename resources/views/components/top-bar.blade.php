{{-- The bar at the top of every page: a greeting, the bell and the profile menu. Its style is in resources/css/top-bar.css. --}}
@php
    $user = auth()->user();

    $greeting = match (true) {
        now()->hour < 12 => 'Good morning',
        now()->hour < 17 => 'Good afternoon',
        default => 'Good evening',
    };
@endphp

<flux:header class="top-bar">
    <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" aria-label="Open the menu" />

    <p class="min-w-0 truncate text-zinc-600 dark:text-zinc-300">
        {{ $greeting }}, <span class="font-bold text-zinc-900 dark:text-white">{{ Str::before($user->name, ' ') }}</span>
    </p>

    <flux:spacer />

    <livewire:pending-bell />

    <flux:dropdown position="bottom" align="end">
        <button type="button" class="top-bar-button p-1" aria-label="Your profile menu" data-test="profile-menu-button">
            <span class="top-bar-initials">{{ $user->initials() }}</span>
        </button>

        <flux:menu class="w-60">
            <div class="px-2 pt-1.5 pb-2 text-sm">
                <p class="truncate font-semibold text-zinc-900 dark:text-white">{{ $user->name }}</p>
                <p class="truncate text-zinc-600 dark:text-zinc-300">{{ $user->email }}</p>
            </div>
            <flux:menu.separator />
            <flux:menu.item :href="route('profile.edit')" icon="user" wire:navigate>My profile</flux:menu.item>
            {{-- Opens the settings pages, where the password and security page is one click away --}}
            <flux:menu.item :href="route('appearance.edit')" icon="cog-6-tooth" wire:navigate>Settings</flux:menu.item>
            <flux:menu.separator />
            <x-logout-form>
                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">Log out</flux:menu.item>
            </x-logout-form>
        </flux:menu>
    </flux:dropdown>
</flux:header>
