{{-- One design for every error page: what happened, and what to do next. --}}
@props(['title', 'message'])

<!DOCTYPE html>
<html lang="en">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-dvh items-center justify-center bg-zinc-50 p-6 antialiased dark:bg-zinc-900">
        <main class="max-w-md text-center">
            <x-app-logo-icon class="mx-auto size-14 text-done" />
            <h1 class="mt-6 text-3xl font-bold tracking-tight text-balance text-zinc-900 dark:text-white">{{ $title }}</h1>
            <p class="mt-3 text-balance text-zinc-600 dark:text-zinc-300">{{ $message }}</p>
            <flux:button variant="primary" class="mt-8" :href="url('/')">Go to the daily board</flux:button>
        </main>
    </body>
</html>
