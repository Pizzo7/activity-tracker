@php
    // The chosen period in words, for example "23 Dec to 29 Dec 2026".
    if ($this->dateProblem === null) {
        [$first, $last] = [\Carbon\CarbonImmutable::parse($from), \Carbon\CarbonImmutable::parse($to)];

        $title = $first->isSameDay($last)
            ? $last->format('l j F Y')
            : $first->format($first->isSameYear($last) ? 'j M' : 'j M Y').' to '.$last->format('j M Y');
    }
@endphp

<section class="mx-auto w-full max-w-6xl space-y-6">
    <x-page-header title="Reports" description="Search the history of updates between any two dates.">
        <flux:button variant="primary" icon="arrow-down-tray" wire:click="export" :disabled="$this->dateProblem !== null">Download CSV</flux:button>
    </x-page-header>

    {{-- 1. The report: the period, the filters and the updates that match --}}
    <x-panel>
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
            <div>
                <h2 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $title ?? 'Choose a period' }}</h2>
                @if ($this->dateProblem)
                    <p role="alert" class="mt-0.5 text-sm font-medium text-pending-ink">{{ $this->dateProblem }}</p>
                @else
                    <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">
                        {{ number_format($this->totals['updates']) }} {{ Str::plural('update', $this->totals['updates']) }}:
                        {{ number_format($this->totals['marked done']) }} done, {{ number_format($this->totals['marked pending']) }} pending,
                        by {{ $this->totals['people'] }} {{ Str::plural('person', $this->totals['people']) }}
                    </p>
                @endif
            </div>

            {{-- Quick periods --}}
            <div class="grid w-full grid-cols-2 gap-1 rounded-lg bg-zinc-100 p-1 sm:flex sm:w-auto dark:bg-zinc-700" role="group" aria-label="Quick periods">
                @foreach ($this->periods as $name => $period)
                    <button type="button" wire:click="choosePeriod('{{ $name }}')" aria-pressed="{{ $period === ['from' => $from, 'to' => $to] ? 'true' : 'false' }}" class="choice-button">{{ $name }}</button>
                @endforeach
            </div>
        </div>

        {{-- Filters. The results change as soon as one of them changes. --}}
        <div class="mt-5 grid grid-cols-2 gap-x-3 gap-y-4 sm:grid-cols-3 xl:grid-cols-[1.7fr_1fr_1fr_1.3fr_1.1fr_0.9fr]">
            <div class="max-sm:col-span-2">
                <flux:input type="search" label="Search" icon="magnifying-glass" placeholder="Remark, name or staff ID" wire:model.live.debounce.300ms="search" />
            </div>

            <div class="max-sm:col-span-2">
                <flux:input type="date" label="From" wire:model.live="from" />
            </div>
            <div class="max-sm:col-span-2">
                <flux:input type="date" label="To" wire:model.live="to" />
            </div>

            <div class="max-sm:col-span-2">
                <flux:select label="Activity" wire:model.live="activity">
                    <flux:select.option value="">All activities</flux:select.option>
                    @foreach ($this->activities as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:select label="Person" wire:model.live="person">
                <flux:select.option value="">Everyone</flux:select.option>
                @foreach ($this->people as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select label="Status" wire:model.live="status">
                <flux:select.option value="">Any status</flux:select.option>
                @foreach (\App\Enums\ActivityStatus::cases() as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        @if ($search || $activity || $person || $status)
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" class="mt-3">Clear filters</flux:button>
        @endif

        @if ($this->dateProblem === null)
            <div class="fades-while-loading mt-5 border-t border-zinc-200 dark:border-zinc-700">
                {{-- One group for each day, newest first. The day opens on the daily board. --}}
                @forelse ($this->updates->groupBy(fn ($update) => $update->work_date->toDateString()) as $date => $updates)
                    <h3 class="-mx-2 mt-4 rounded-md bg-zinc-100 px-2 py-1.5 text-sm font-semibold dark:bg-zinc-700/60">
                        <a href="{{ route('board', ['date' => $date]) }}" wire:navigate class="text-zinc-900 hover:underline dark:text-white">{{ $updates->first()->work_date->format('l j F Y') }}</a>
                    </h3>

                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($updates as $update)
                            <li wire:key="update-{{ $update->id }}" class="report-row">
                                <span class="report-time">{{ $update->created_at->isSameDay($update->work_date) ? $update->created_at->format('H:i') : $update->created_at->format('j M, H:i') }}</span>
                                <span class="report-text">
                                    <span class="block font-medium text-zinc-900 dark:text-white">{{ $update->activity->title }}</span>
                                    <span class="mt-0.5 block">{{ $update->remark ?? 'No remark' }}</span>
                                </span>
                                <span class="report-status"><x-status-badge :status="$update->status" /></span>
                                <span class="report-person">
                                    <span class="block font-medium text-zinc-900 dark:text-white">{{ $update->user->name }}</span>
                                    <span class="mt-0.5 block">{{ $update->user->staff_id }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @empty
                    <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">No updates match these filters. Try a longer period.</p>
                @endforelse

                @if ($this->updates->hasPages())
                    <flux:pagination :paginator="$this->updates" />
                @endif
            </div>
        @endif
    </x-panel>

    @if ($this->dateProblem === null)
        {{-- 2. What the list above cannot show: the days with no update at all --}}
        @if ($this->missed !== [])
            <x-panel class="fades-while-loading">
                <h2 class="text-xl font-bold text-zinc-900 dark:text-white">Days without an update</h2>
                <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">The activity was on the list, but nobody updated it. Today is not counted yet.</p>

                <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 text-sm dark:divide-zinc-700 dark:border-zinc-700">
                    @foreach ($this->missed as $row)
                        @php
                            $shown = array_map(fn (string $day): string => \Carbon\CarbonImmutable::parse($day)->format('D j M'), array_slice($row['days'], 0, 5));
                            $more = count($row['days']) - count($shown);
                        @endphp

                        <li class="grid gap-x-6 gap-y-0.5 py-3 sm:grid-cols-[minmax(0,1fr)_5rem_minmax(0,1fr)]">
                            <span class="font-medium text-zinc-900 dark:text-white">{{ $row['title'] }}</span>
                            <span class="font-medium text-pending-ink">{{ count($row['days']) }} {{ Str::plural('day', count($row['days'])) }}</span>
                            <span class="text-zinc-600 dark:text-zinc-300">{{ implode(', ', $shown) }}{{ $more > 0 ? " and {$more} more" : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif
    @endif
</section>
