<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Reports</flux:heading>
            <flux:text class="mt-1">Search the history of updates between any two dates.</flux:text>
        </div>

        <flux:button icon="arrow-down-tray" wire:click="export" :disabled="$this->dateProblem !== null">Download CSV</flux:button>
    </div>

    {{-- Filters. The results change as soon as one of them changes. --}}
    <div class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" wire:click="showLastDays(1)">Today</flux:button>
            <flux:button size="sm" wire:click="showLastDays(7)">Last 7 days</flux:button>
            <flux:button size="sm" wire:click="showLastDays(30)">Last 30 days</flux:button>
            <flux:button size="sm" wire:click="showThisMonth">This month</flux:button>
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
    </div>

    @if ($this->dateProblem)
        <flux:text role="alert" class="font-medium text-amber-700! dark:text-amber-300!">{{ $this->dateProblem }}</flux:text>
    @else
        {{-- Totals --}}
        <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach ($this->totals as $label => $number)
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ number_format($number) }}</dd>
                </div>
            @endforeach
        </dl>

        {{-- Results --}}
        @if ($this->updates->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
                <flux:text>No updates match these filters. Try a longer period.</flux:text>
            </div>
        @else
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
                                <a href="{{ route('dashboard', ['date' => $update->work_date->toDateString()]) }}" wire:navigate class="font-medium text-zinc-900 underline dark:text-white">{{ $update->work_date->format('D j M Y') }}</a>
                                <div>{{ $update->created_at->isSameDay($update->work_date) ? $update->created_at->format('H:i') : $update->created_at->format('j M, H:i') }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="min-w-48 whitespace-normal align-top">{{ $update->activity->title }}</flux:table.cell>
                            <flux:table.cell class="align-top">
                                <flux:badge size="sm" color="{{ $update->status === \App\Enums\ActivityStatus::Done ? 'green' : 'amber' }}">{{ $update->status->label() }}</flux:badge>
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
        @endif
    @endif
</section>
