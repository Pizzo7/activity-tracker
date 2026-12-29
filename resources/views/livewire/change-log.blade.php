<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Change log" description="Everything that admins changed. The daily work of the team is in the reports." />

    <x-panel class="mt-6">
        {{-- Search and filters. The list changes as soon as one of them changes. --}}
        <div class="log-filters">
            <flux:input type="search" label="Search" icon="magnifying-glass" placeholder="Change or admin" wire:model.live.debounce.300ms="search" />

            <flux:select label="About" wire:model.live="area">
                <flux:select.option value="">Everything</flux:select.option>
                @foreach (\App\Models\AdminChange::AREAS as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input type="date" label="From" wire:model.live="from" />
            <flux:input type="date" label="To" wire:model.live="to" />
        </div>

        <div class="mt-4 flex min-h-8 items-center justify-between gap-4 text-sm text-zinc-600 dark:text-zinc-300">
            <p role="status">{{ number_format($this->changes->total()) }} {{ Str::plural('change', $this->changes->total()) }}</p>
            @if ($search || $area || $from || $to)
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
            @endif
        </div>

        <div class="fades-while-loading">
            {{-- One group for each day, newest first --}}
            @forelse ($this->changes->groupBy(fn ($change) => $change->created_at->toDateString()) as $changes)
                <h2 class="-mx-2 mt-2 rounded-md bg-zinc-100 px-2 py-1.5 text-sm font-semibold text-zinc-900 dark:bg-zinc-700/60 dark:text-white">{{ $changes->first()->created_at->format('l j F Y') }}</h2>

                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($changes as $change)
                        <li wire:key="change-{{ $change->id }}" class="log-row">
                            <time datetime="{{ $change->created_at->toIso8601String() }}">{{ $change->created_at->format('H:i') }}</time>
                            <p class="min-w-0 font-medium wrap-break-word text-zinc-900 dark:text-white">{{ $change->description }}</p>
                            <p>{{ \App\Models\AdminChange::AREAS[$change->area] ?? $change->area }}</p>
                            <p>{{ $change->user->name }}</p>
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">{{ $search || $area || $from || $to ? 'No change matches these filters.' : 'No changes yet. They appear here when an admin adds or changes something.' }}</p>
            @endforelse

            @if ($this->changes->hasPages())
                <flux:pagination :paginator="$this->changes" />
            @endif
        </div>
    </x-panel>
</section>
