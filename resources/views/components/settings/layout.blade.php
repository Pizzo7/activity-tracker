{{-- The frame around every settings page: the heading and the tabs. --}}
@php
    $tabs = [
        ['route' => 'profile.edit', 'label' => 'Profile', 'icon' => 'user'],
        ['route' => 'security.edit', 'label' => 'Security', 'icon' => 'lock-closed'],
        ['route' => 'appearance.edit', 'label' => 'Appearance', 'icon' => 'sun'],
    ];
@endphp

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Settings" description="Your account and how the app looks for you." />

    <nav aria-label="Settings" class="mt-5 flex border-b border-zinc-200 dark:border-zinc-700">
        @foreach ($tabs as $tab)
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                @if (request()->routeIs($tab['route'])) aria-current="page" @endif
                class="settings-tab"
            >
                <flux:icon :name="$tab['icon']" class="size-4.5 max-sm:hidden" />
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>

    {{ $slot }}
</section>
