<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        {{-- These pages are always light, so they match the photo even when the computer uses dark mode. --}}
        @include('partials.head', ['alwaysLight' => true])
    </head>
    <body class="login-page antialiased" style="background-image: url('{{ asset('images/login-background.webp') }}')">
        <main class="login-card">
            <x-app-logo-icon class="login-logo" />

            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
