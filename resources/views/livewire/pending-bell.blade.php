<div>
    <flux:dropdown position="bottom" align="end">
        <button type="button" class="top-bar-button relative size-10 justify-center" aria-label="Notifications: {{ $pending->count() }} pending today" data-test="bell">
            <flux:icon.bell class="size-5.5" />
            @if ($pending->isNotEmpty())
                <span class="bell-count" aria-hidden="true">{{ $pending->count() }}</span>
            @endif
        </button>

        <flux:menu class="w-80 max-w-[calc(100vw-2rem)]">
            <p class="px-2 pt-1.5 pb-2 font-semibold text-zinc-900 dark:text-white">Pending today</p>

            @forelse ($pending as $activity)
                {{-- Opens the daily board at this activity --}}
                <flux:menu.item :href="route('dashboard').'#activity-'.$activity->id" wire:key="bell-{{ $activity->id }}" class="items-start!">
                    <span class="mt-1.5 me-3 size-2 shrink-0 rounded-full bg-pending"></span>
                    <span class="min-w-0">
                        <span class="block">{{ $activity->title }}</span>
                        <span class="block truncate text-xs font-normal text-zinc-600 dark:text-zinc-300">
                            @if ($activity->latestUpdate?->status === \App\Enums\ActivityStatus::Pending)
                                {{ $activity->latestUpdate->user->name }}: {{ $activity->latestUpdate->remark }}
                            @else
                                No update yet today
                            @endif
                        </span>
                    </span>
                </flux:menu.item>
            @empty
                <p class="px-2 pb-2 text-sm text-zinc-600 dark:text-zinc-300">Nothing is pending. Everything is done for today.</p>
            @endforelse
        </flux:menu>
    </flux:dropdown>
</div>
