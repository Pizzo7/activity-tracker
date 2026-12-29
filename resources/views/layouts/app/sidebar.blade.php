<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-900">
        {{-- The menu is always green, so its contents always use the "dark" colours. Its style is in resources/css/sidebar.css. --}}
        <flux:sidebar sticky collapsible class="dark sidebar">
            <flux:sidebar.header>
                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="squares-2x2" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    Dashboard
                </flux:sidebar.item>

                <flux:sidebar.item icon="clipboard-document-check" :href="route('board')" :current="request()->routeIs('board')" wire:navigate>
                    Daily board
                </flux:sidebar.item>

                <flux:sidebar.item icon="document-chart-bar" :href="route('reports.index')" :current="request()->routeIs('reports.*')" wire:navigate>
                    Reports
                </flux:sidebar.item>

                {{-- Only admins see these. The pages themselves check the permission again. --}}
                @can('manage-activities')
                    <flux:sidebar.item icon="queue-list" :href="route('activities.index')" :current="request()->routeIs('activities.*')" wire:navigate>
                        Activities
                    </flux:sidebar.item>
                @endcan

                @can('manage-staff')
                    <flux:sidebar.item icon="users" :href="route('staff.index')" :current="request()->routeIs('staff.*')" wire:navigate>
                        Staff
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="briefcase" :href="route('job-titles.index')" :current="request()->routeIs('job-titles.*')" wire:navigate>
                        Job titles
                    </flux:sidebar.item>
                @endcan

                @can('see-change-log')
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('change-log')" :current="request()->routeIs('change-log')" wire:navigate>
                        Change log
                    </flux:sidebar.item>
                @endcan

                {{-- Settings drops open when you point at it. A click keeps it open or closes it, and that is how it works on a phone. --}}
                @php($inSettings = request()->routeIs('profile.edit', 'security.edit', 'appearance.edit'))
                <div
                    x-data="{ hover: false, keepOpen: @js($inSettings) }"
                    x-on:pointerenter="hover = $event.pointerType === 'mouse'"
                    x-on:pointerleave="hover = false"
                >
                    <flux:sidebar.item
                        as="button"
                        icon="cog-6-tooth"
                        icon:trailing="chevron-down"
                        class="sidebar-group"
                        aria-controls="settings-pages"
                        x-bind:aria-expanded="hover || keepOpen"
                        x-on:click="keepOpen = ! keepOpen; hover = false"
                    >
                        Settings
                    </flux:sidebar.item>

                    <div id="settings-pages" class="sidebar-group-pages" x-show="hover || keepOpen" x-collapse.duration.150ms @unless ($inSettings) x-cloak @endunless>
                        <flux:sidebar.item icon="user" :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>Profile</flux:sidebar.item>
                        <flux:sidebar.item icon="lock-closed" :href="route('security.edit')" :current="request()->routeIs('security.edit')" wire:navigate>Security</flux:sidebar.item>
                        <flux:sidebar.item icon="sun" :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" wire:navigate>Appearance</flux:sidebar.item>
                    </div>
                </div>
            </flux:sidebar.nav>

            <flux:spacer />

            <div class="sidebar-bottom">
                <x-logout-form>
                    <flux:sidebar.item as="button" type="submit" icon="arrow-right-start-on-rectangle" data-test="logout-button">
                        Log out
                    </flux:sidebar.item>
                </x-logout-form>
            </div>

            {{-- Flux remembers a closed menu in the browser. This closes it before the page is drawn, so it never flashes open. --}}
            <script>
                if (localStorage.getItem('flux-sidebar-collapsed-desktop') === 'true' && matchMedia('(min-width: 64rem)').matches) {
                    document.querySelector('[data-flux-sidebar]').setAttribute('data-flux-sidebar-collapsed-desktop', '');
                }
            </script>
        </flux:sidebar>

        <x-top-bar />

        {{ $slot }}

        <x-are-you-sure />

        @persist('toast')
            <flux:toast.group position="bottom center">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        {{-- A success message from the page before this one --}}
        @session('success')
            <div x-data x-init="setTimeout(() => $flux.toast({ variant: 'success', ...@js($value) }), 300)"></div>
        @endsession

        <x-page-loader />

        @fluxScripts
    </body>
</html>
