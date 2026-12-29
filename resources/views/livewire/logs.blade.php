<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Logs" description="Everything that everyone did, newest first." />

    <x-panel class="mt-6">
        {{-- Search and filters. The list changes as soon as one of them changes. --}}
        <div class="report-filters">
            <flux:input type="search" label="Search" icon="magnifying-glass" placeholder="Search the logs" wire:model.live.debounce.300ms="search" />

            <flux:select label="Person" wire:model.live="person">
                <flux:select.option value="">Everyone</flux:select.option>
                @foreach ($this->people as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input type="date" label="From" wire:model.live="from" />
            <flux:input type="date" label="To" wire:model.live="to" />

            <flux:select label="About" wire:model.live="area">
                <flux:select.option value="">Everything</flux:select.option>
                @foreach (\App\Models\LogEntry::AREAS as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="mt-4 flex min-h-8 items-center justify-between gap-4 text-sm text-zinc-600 dark:text-zinc-300">
            <p role="status">{{ number_format($this->lines->total()) }} {{ Str::plural('line', $this->lines->total()) }}</p>
            @if ($search || $person || $area || $from || $to)
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
            @endif
        </div>

        <div class="fades-while-loading">
            {{-- One group for each day --}}
            @forelse ($this->lines->groupBy(fn ($line) => substr($line->created_at, 0, 10)) as $day => $lines)
                <h2 class="-mx-2 mt-2 rounded-md bg-zinc-100 px-2 py-1.5 text-sm font-semibold text-zinc-900 dark:bg-zinc-700/60 dark:text-white">{{ \Carbon\CarbonImmutable::parse($day)->format('l j F Y') }}</h2>

                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lines as $line)
                        <li wire:key="line-{{ $line->area === 'work' ? 'work' : 'entry' }}-{{ $line->id }}" class="log-row opens-details">
                            <time>{{ substr($line->created_at, 11, 5) }}</time>

                            <div class="min-w-0 wrap-break-word">
                                @if ($line->area === 'work')
                                    {{-- An update opens the details of the activity, at this update. --}}
                                    <p class="font-medium text-zinc-900 dark:text-white">
                                        <a href="{{ route('activities.show', ['activity' => $line->activity_id, 'update' => $line->id]) }}#update-{{ $line->id }}" class="row-link">Marked "{{ $line->text }}" as {{ $line->status }}</a>
                                    </p>
                                    @if ($line->remark)
                                        <p class="mt-0.5 line-clamp-1">{{ $line->remark }}</p>
                                    @endif
                                @else
                                    <p class="font-medium text-zinc-900 dark:text-white">{{ $line->text }}</p>
                                @endif
                            </div>

                            <p>{{ \App\Models\LogEntry::AREAS[$line->area] ?? $line->area }}</p>

                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $line->name }}</p>
                                <p class="mt-0.5">{{ $line->staff_id }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">Nothing matches these filters.</p>
            @endforelse

            @if ($this->lines->hasPages())
                <flux:pagination :paginator="$this->lines" />
            @endif
        </div>
    </x-panel>
</section>
