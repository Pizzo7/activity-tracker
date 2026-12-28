<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-900">
        <div class="grid min-h-dvh lg:grid-cols-[11fr_9fr]">
            {{-- Left: the photo. Phones do not show it, so the form opens faster. --}}
            <div class="relative hidden bg-forest lg:block">
                <img src="{{ asset('images/login.webp') }}" alt="" class="absolute inset-0 size-full object-cover object-[50%_30%]" />
            </div>

            {{-- Right: the form on a card, with soft green curves behind it --}}
            <div class="relative isolate flex items-center justify-center overflow-hidden p-5 sm:p-10">
                <svg class="absolute inset-0 -z-10 size-full dark:opacity-40" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                    <defs>
                        <linearGradient id="green" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#17b45c" />
                            <stop offset="1" stop-color="#057a35" />
                        </linearGradient>
                    </defs>
                    <path class="fill-white dark:fill-transparent" d="M0 0h600v800H0z" />
                    <path fill="#86dba6" opacity=".6" d="M600 0v430C470 400 370 250 380 0z" />
                    <path fill="url(#green)" d="M600 0v210C540 170 500 90 505 0z" />
                    <path fill="#86dba6" opacity=".6" d="M0 800C40 640 190 560 330 610s230 40 270-60v250z" />
                    <path fill="url(#green)" d="M230 800c50-90 170-140 370-110v110z" />
                </svg>

                <div class="login-card w-full max-w-md rounded-3xl p-7 sm:p-10">
                    <x-app-logo-icon class="mx-auto mb-5 size-14 text-done" />

                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
