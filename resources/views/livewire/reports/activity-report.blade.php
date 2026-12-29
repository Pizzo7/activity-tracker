<section class="mx-auto w-full max-w-6xl space-y-8">
    <x-page-header title="Reports" description="Search the history of updates between any two dates.">
        <flux:button variant="primary" icon="arrow-down-tray" wire:click="export" :disabled="$this->dateProblem !== null">Download CSV</flux:button>
    </x-page-header>

    {{-- Filters. The results change as soon as one of them changes. --}}
    <x-panel class="space-y-5">
        <div class="flex flex-wrap gap-2">
            @foreach ($this->periods as $name => $period)
                <flux:button
                    size="sm"
                    :variant="$period === ['from' => $from, 'to' => $to] ? 'primary' : 'outline'"
                    wire:click="choosePeriod('{{ $name }}')"
                >
                    {{ $name }}
                </flux:button>
            @endforeach
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <flux:input type="date" label="From" wire:model.live="from" />
            <flux:input type="date" label="To" wire:model.live="to" />

            <flux:select label="Activity" wire:model.live="activity">
                <flux:select.option value="">All activities</flux:select.option>
                @foreach ($this->activities as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->title }}</flux:select.option>
                @endforeach
            </flux:select>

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

        @if ($activity || $person || $status)
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
        @endif
    </x-panel>

    @if ($this->dateProblem)
        <flux:text role="alert" class="font-medium text-amber-700! dark:text-amber-300!">{{ $this->dateProblem }}</flux:text>
    @else
        {{-- Totals --}}
        <dl class="flex flex-wrap gap-x-10 gap-y-3 pt-2">
            @foreach ($this->totals as $label => $number)
                <div class="flex items-baseline gap-2">
                    <dd class="text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($number) }}</dd>
                    <dt class="text-zinc-600 dark:text-zinc-300">{{ $label }}</dt>
                </div>
            @endforeach
        </dl>

        {{-- Results --}}
        @if ($this->updates->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
                <flux:text>No updates match these filters. Try a longer period.</flux:text>
            </div>
        @else
            <x-panel class="fades-while-loading">
                <flux:table :paginate="$this->updates">
                    <flux:table.columns>
                        <flux:table.column>Day</flux:table.column>
                        <flux:table.column>Activity</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Remark</flux:table.column>
                        <flux:table.column>Updated by</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->updates as $update)
                            <flux:table.row wire:key="update-{{ $update->id }}">
                                <flux:table.cell class="align-top">
                                    <a href="{{ route('board', ['date' => $update->work_date->toDateString()]) }}" wire:navigate class="font-medium text-zinc-900 underline dark:text-white">{{ $update->work_date->format('D j M Y') }}</a>
                                    <div>{{ $update->created_at->isSameDay($update->work_date) ? $update->created_at->format('H:i') : $update->created_at->format('j M, H:i') }}</div>
                                </flux:table.cell>
                                <flux:table.cell class="min-w-48 whitespace-normal align-top">{{ $update->activity->title }}</flux:table.cell>
                                <flux:table.cell class="align-top">
                                    <x-status-badge :status="$update->status" />
                                </flux:table.cell>
                                <flux:table.cell class="min-w-56 whitespace-normal break-words align-top">{{ $update->remark ?? '-' }}</flux:table.cell>
                                <flux:table.cell class="align-top">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $update->user->name }}</div>
                                    <div>{{ $update->user->staff_id }}</div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </x-panel>
        @endif

        {{-- What the list above cannot show: the days with no update at all --}}
        @if ($this->missed !== [])
            <x-panel class="fades-while-loading">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Days without an update</h2>
                <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">The activity was on the list, but nobody updated it. Today is not counted yet.</p>

                <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 text-sm dark:divide-zinc-700 dark:border-zinc-700">
                    @foreach ($this->missed as $row)
                        @php
                            $shown = array_map(fn (string $day): string => \Carbon\CarbonImmutable::parse($day)->format('D j M'), array_slice($row['days'], 0, 5));
                            $more = count($row['days']) - count($shown);
                        @endphp

                        <li class="grid gap-x-6 gap-y-0.5 py-3 sm:grid-cols-[minmax(0,1fr)_5rem_minmax(0,1fr)]">
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $row['title'] }}</span>
                            <span class="font-medium text-pending-ink">{{ count($row['days']) }} {{ Str::plural('day', count($row['days'])) }}</span>
                            <span class="text-zinc-600 dark:text-zinc-300">{{ implode(', ', $shown) }}{{ $more > 0 ? " and {$more} more" : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif
    @endif
</section>
