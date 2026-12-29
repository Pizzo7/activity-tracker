{{-- One part of a settings page: a white box with a heading. A button in the "action" slot sits beside the heading. --}}
@props(['title', 'description', 'action' => null])

<x-panel>
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4">
        <div class="min-w-0 flex-1 basis-64">
            <h2 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $title }}</h2>
            <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
        </div>
        {{ $action }}
    </div>

    @if ($slot->hasActualContent())
        <div class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-700">{{ $slot }}</div>
    @endif
</x-panel>
