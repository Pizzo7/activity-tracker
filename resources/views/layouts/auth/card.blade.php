<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        {{-- These pages are always light, so they match the photo even when the computer uses dark mode. --}}
        @include('partials.head', ['alwaysLight' => true])
    </head>
    <body class="login-page antialiased" style="background-image: url('{{ asset('images/login-background.webp') }}')">
        <svg class="login-curves" viewBox="0 0 531 459" aria-hidden="true">
            <defs>
                <linearGradient id="curve-green">
                    <stop offset="0" stop-color="#048a3c" />
                    <stop offset="1" stop-color="#4fb06a" />
                </linearGradient>
            </defs>
            <path fill="#8ecf99" d="M0 459C35 430 70 405 108 385 235 325 425 285 513 36L531 0v459Z" />
            <path fill="url(#curve-green)" d="M100 459c40-34 80-59 129-74 96-35 231-90 284-236l18-24v334Z" />
        </svg>

        <main class="login-card">
            <x-app-logo-icon class="login-logo" />

            {{ $slot }}

            {{-- Inside the card, so the photo stays visible while signing in --}}
            <x-page-loader />
        </main>

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
