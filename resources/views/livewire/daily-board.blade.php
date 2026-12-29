@php
    $total = $this->activities->count();
    $done = $this->activities->filter(fn ($activity) => $activity->endedDone())->count();
    $choices = ['' => "All ({$total})", 'pending' => 'Pending ('.($total - $done).')', 'done' => "Done ({$done})"];
@endphp

{{-- The board refreshes itself every 30 seconds, so everyone sees new updates. --}}
<section class="mx-auto w-full max-w-6xl space-y-6" wire:poll.30s="refreshBoard">
    <x-page-header title="Daily board" description="The team's shared list for each day." />

    {{-- 1. The activities: what is done and what still needs someone --}}
    <x-panel>
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
            <div>
                <h2 class="text-xl font-bold text-zinc-900 dark:text-white">Activities</h2>
                <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ $this->day->format('l j F') }}: {{ $done }} of {{ $total }} done
                </p>
            </div>

            {{-- The day to show. It changes both lists below. --}}
            <div class="flex items-center gap-2">
                <flux:button icon="chevron-left" aria-label="Previous day" wire:click="$set('date', '{{ $this->day->subDay()->toDateString() }}')" />
                <flux:input type="date" aria-label="Choose a day" wire:model.live="date" max="{{ today()->toDateString() }}" />
                <flux:button icon="chevron-right" aria-label="Next day" :disabled="$this->day->isToday()" wire:click="$set('date', '{{ $this->day->addDay()->toDateString() }}')" />
            </div>
        </div>

        @unless ($this->isOpen)
            <p class="mt-4 flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                <flux:icon.lock-closed variant="micro" />
                This day is closed. You can read it, but not change it.
            </p>
        @endunless

        {{-- Filter and search. The numbers always count the whole day. --}}
        @if ($total > 0)
            <div class="board-filters mt-5">
                <flux:input type="search" icon="magnifying-glass" aria-label="Search activities" placeholder="Search activities" wire:model.live.debounce.300ms="search" />
                <flux:select aria-label="Which activities to show" wire:model.live="show">
                    @foreach ($choices as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif

        <div class="mt-4">
            {{-- Column names, for wide screens only --}}
            <div class="list-head board-row" aria-hidden="true">
                <span>What to do</span>
                <span>Status</span>
                <span>Last update</span>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->listed as $activity)
                    @php
                        $last = $activity->updates->last();
                        $status = $last?->status ?? \App\Enums\ActivityStatus::Pending;
                        $previous = $this->previousUpdates->get($activity->id);
                    @endphp

                    <article id="activity-{{ $activity->id }}" wire:key="activity-{{ $activity->id }}" class="points-out list-row board-row opens-details">
                        <div>
                            <h3 class="font-medium text-zinc-900 dark:text-white">
                                <a href="{{ route('activities.show', $activity) }}" wire:navigate class="row-link">{{ $activity->title }}</a>
                                @unless ($activity->is_active)
                                    <flux:badge size="sm" class="ms-1">Switched off</flux:badge>
                                @endunless
                            </h3>
                            @if ($activity->description)
                                <p class="mt-0.5 line-clamp-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $activity->description }}</p>
                            @endif
                        </div>

                        <div><x-status-badge :status="$status" /></div>

                        {{-- The last thing said about it. Work left pending on an earlier day shows until someone updates it. --}}
                        <div class="min-w-0 text-sm wrap-break-word text-zinc-600 dark:text-zinc-300">
                            @if ($last)
                                <p class="line-clamp-2 text-zinc-900 dark:text-white">{{ $last->remark ?? 'No remark' }}</p>
                                <p class="mt-0.5">{{ $last->user->name }}, {{ $last->created_at->format('H:i') }}</p>
                            @elseif ($previous?->status === \App\Enums\ActivityStatus::Pending)
                                <p class="line-clamp-2 text-zinc-900 dark:text-white">{{ $previous->remark }}</p>
                                <p class="mt-0.5 font-medium text-pending-ink">Left pending on {{ $previous->work_date->format('D j M') }} by {{ $previous->user->name }}</p>
                                <p class="mt-0.5">{{ $previous->user->phone }}</p>
                            @else
                                <p><x-no-update-yet :$activity :$previous :day="$this->day" /></p>
                            @endif
                        </div>

                        <div class="above-row-link flex items-center gap-1 lg:justify-end">
                            @if ($this->isOpen)
                                <flux:button size="sm" :variant="$status === \App\Enums\ActivityStatus::Done ? 'outline' : 'primary'" wire:click="startUpdate({{ $activity->id }})" aria-label="Update {{ $activity->title }}">Update</flux:button>
                            @endif
                            <x-icon-button icon="eye" name="Details" :of="$activity->title" :href="route('activities.show', $activity)" wire:navigate />
                        </div>
                    </article>
                @empty
                    @if ($total > 0)
                        <div class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">
                            <p>{{ $show === 'pending' && $search === '' ? 'Nothing is pending. Everything is done for this day.' : 'No activity matches.' }}</p>
                            <flux:button size="sm" wire:click="clearFilters" class="mt-3">Show all</flux:button>
                        </div>
                    @elseif ($this->day->isToday())
                        <x-no-activities />
                    @else
                        <p class="py-6 text-zinc-600 dark:text-zinc-300">There were no activities on this day.</p>
                    @endif
                @endforelse
            </div>
        </div>
    </x-panel>

    {{-- 2. The handover: every update of the day, with who made it and when --}}
    <x-panel>
        <h2 class="text-xl font-bold text-zinc-900 dark:text-white">Updates by the team</h2>
        <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">{{ $this->day->format('l j F') }}, newest first. Read this at handover.</p>

        <div class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @forelse ($this->updates as $update)
                <div wire:key="update-{{ $update->id }}" class="opens-details grid items-start gap-x-6 gap-y-2 py-4 text-sm text-zinc-600 lg:grid-cols-[4rem_minmax(0,1fr)_5rem_14rem] dark:text-zinc-300">
                    <time datetime="{{ $update->created_at->toIso8601String() }}" class="font-medium text-zinc-900 dark:text-white">
                        {{ $update->created_at->format($update->created_at->isSameDay($update->work_date) ? 'H:i' : 'j M, H:i') }}
                    </time>

                    <div class="min-w-0 wrap-break-word">
                        <p class="font-medium text-zinc-900 dark:text-white"><x-update-link :$update /></p>
                        <p class="mt-0.5 line-clamp-2">{{ $update->remark ?? 'No remark' }}</p>
                    </div>

                    <div><x-status-badge :status="$update->status" /></div>

                    <x-person-details :person="$update->user" />
                </div>
            @empty
                <p class="py-6 text-sm text-zinc-600 dark:text-zinc-300">No updates yet. They appear here as soon as someone saves one.</p>
            @endforelse
        </div>
    </x-panel>

    {{-- The update window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-lg">
        <form wire:submit="saveUpdate" class="space-y-6">
            <div class="pe-8">
                <flux:heading size="lg">Update activity</flux:heading>
                <flux:text class="mt-1">{{ $this->activities->find($activityId)?->title }}, {{ $this->day->format('l j F') }}</flux:text>
            </div>

            @error('notice')
                <p role="alert" class="rounded-lg bg-pending/15 px-4 py-3 text-sm font-medium text-pending-ink">{{ $message }}</p>
            @enderror

            <flux:radio.group wire:model="status" label="Status">
                @foreach (\App\Enums\ActivityStatus::cases() as $option)
                    <flux:radio value="{{ $option->value }}" label="{{ $option->label() }}" />
                @endforeach
            </flux:radio.group>

            <flux:textarea wire:model="remark" label="Remark (needed if pending)" placeholder="What did you find? If it is pending, what is left to do and why?" rows="3" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save update</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
