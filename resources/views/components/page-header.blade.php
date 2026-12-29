{{-- The heading at the top of a page. Buttons placed inside it appear on the right. "back" adds an arrow that leads to that address. --}}
@props(['title', 'description' => null, 'back' => null])

<header class="flex flex-wrap items-center justify-between gap-x-8 gap-y-5">
    <div>
        <div class="flex items-start gap-2">
            @if ($back)
                <x-icon-button icon="arrow-left" name="Back" :href="$back" wire:navigate class="-ms-1.5 shrink-0" />
            @endif
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $title }}</h1>
        </div>
        @if ($description)
            <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex items-center gap-2">{{ $slot }}</div>
    @endif
</header>
