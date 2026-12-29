<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-900">
        {{-- The menu is always green, so its contents always use the "dark" colours. Its style is in resources/css/sidebar.css. --}}
        <flux:sidebar sticky collapsible="mobile" class="dark sidebar lg:w-sidebar">
            <flux:sidebar.header>
                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="clipboard-document-check" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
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
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            <x-logout-form class="sidebar-logout">
                <flux:sidebar.item as="button" type="submit" icon="arrow-right-start-on-rectangle" data-test="logout-button">
                    Log out
                </flux:sidebar.item>
            </x-logout-form>
        </flux:sidebar>

        <x-top-bar />

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-page-loader />

        @fluxScripts
    </body>
</html>
