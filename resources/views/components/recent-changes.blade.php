{{-- The latest changes made by admins on this page. --}}
@props(['changes'])

@if ($changes->isNotEmpty())
    <x-panel class="mt-6">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-bold text-zinc-900 dark:text-white">Recent changes</h2>
            <a href="{{ route('change-log', ['area' => $changes->first()->area]) }}" wire:navigate class="text-sm text-zinc-900 underline underline-offset-4 dark:text-white">See all</a>
        </div>

        <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 text-sm dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($changes as $change)
                <li class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-0.5 py-3">
                    <span class="text-zinc-900 dark:text-white">{{ $change->description }}</span>
                    <span class="text-zinc-600 dark:text-zinc-300">{{ $change->user->name }}, {{ $change->created_at->format('j M, H:i') }}</span>
                </li>
            @endforeach
        </ul>
    </x-panel>
@endif
