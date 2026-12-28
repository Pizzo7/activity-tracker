{{-- The heading at the top of a page. Buttons placed inside it appear on the right. --}}
@props(['title', 'description' => null])

<header class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex items-center gap-2">{{ $slot }}</div>
    @endif
</header>
