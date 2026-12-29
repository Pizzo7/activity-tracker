{{-- One part of a settings page: what it is on the left, and a white box to work in on the right. --}}
@props(['title', 'description'])

<div class="settings-section grid gap-x-10 gap-y-4 py-8 lg:grid-cols-[17rem_minmax(0,1fr)]">
    <div>
        <h2 class="font-semibold text-zinc-900 dark:text-white">{{ $title }}</h2>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
    </div>

    <x-panel>{{ $slot }}</x-panel>
</div>
