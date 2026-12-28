@php
    // An activity is done when its LAST update of the day says done. No update yet means pending.
    [$done, $pending] = $this->activities->partition(
        fn ($activity) => $activity->updates->last()?->status === \App\Enums\ActivityStatus::Done
    );
    $total = $this->activities->count();
@endphp

{{-- The board refreshes itself every 30 seconds, so everyone sees new updates. --}}
<section class="mx-auto w-full max-w-6xl" wire:poll.30s>
    {{-- The day, and how to move to another one --}}
    <header class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">
                {{ $this->day->format('l j F') }}
            </h1>
            <p class="mt-2 text-zinc-600 dark:text-zinc-300">
                @if ($total === 0)
                    There were no activities on this day.
                @elseif ($pending->isEmpty())
                    {{ $done->count() }} of {{ $total }} done. Nothing left to hand over.
                @else
                    {{ $done->count() }} of {{ $total }} done, <span class="font-semibold text-pending-ink">{{ $pending->count() }} still pending</span>
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            <flux:button icon="chevron-left" aria-label="Previous day" wire:click="$set('date', '{{ $this->day->subDay()->toDateString() }}')" />
            <flux:input type="date" aria-label="Choose a day" wire:model.live="date" max="{{ today()->toDateString() }}" />
            <flux:button icon="chevron-right" aria-label="Next day" :disabled="$this->day->isToday()" wire:click="$set('date', '{{ $this->day->addDay()->toDateString() }}')" />
        </div>
    </header>

    {{-- The day line: who worked when --}}
    @if ($this->lanes !== [])
        <div class="mt-8 rounded-xl bg-white px-5 py-4 text-zinc-700 ring-1 ring-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:ring-zinc-700">
            <x-day-line :lanes="$this->lanes" :now="$this->day->isToday() ? now()->hour * 60 + now()->minute : null" />
        </div>
    @endif

    @unless ($this->isOpen)
        <p class="mt-6 flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
            <flux:icon.lock-closed variant="micro" />
            This day is closed. You can read it, but not change it.
        </p>
    @endunless

    {{-- The logbook. Pending comes first, because that is what the next person needs to see. --}}
    @foreach (['Pending' => $pending, 'Done' => $done] as $heading => $activities)
        @continue($activities->isEmpty())

        @php($isPending = $heading === 'Pending')

        <h2 class="mt-10 flex items-center gap-2.5 text-lg font-semibold text-zinc-900 dark:text-white">
            <span class="h-5 w-1.5 rounded-sm {{ $isPending ? 'bg-pending' : 'bg-done' }}" aria-hidden="true"></span>
            {{ $heading }}
            <span class="font-normal text-zinc-500 dark:text-zinc-400">{{ $activities->count() }}</span>
        </h2>

        <div class="mt-3 divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($activities as $activity)
                @php($previous = $this->previousUpdates->get($activity->id))

                <article wire:key="activity-{{ $activity->id }}" class="grid gap-x-10 gap-y-5 py-6 lg:grid-cols-[5fr_7fr]">
                    {{-- Left: the job --}}
                    <div class="flex items-start justify-between gap-4 lg:block">
                        <div>
                            <h3 class="font-semibold text-zinc-900 dark:text-white">{{ $activity->title }}</h3>
                            @if ($activity->description)
                                <p class="mt-1 max-w-prose text-sm text-zinc-600 dark:text-zinc-300">{{ $activity->description }}</p>
                            @endif
                        </div>

                        @if ($this->isOpen)
                            <flux:button size="sm" class="shrink-0 lg:mt-4" :variant="$isPending ? 'primary' : 'outline'" wire:click="startUpdate({{ $activity->id }})">
                                Update
                            </flux:button>
                        @endif
                    </div>

                    {{-- Right: what happened, by whom and when --}}
                    <div class="space-y-5">
                        {{-- Work left pending on an earlier day, shown until someone updates it --}}
                        @if ($activity->updates->isEmpty() && $previous?->status === \App\Enums\ActivityStatus::Pending)
                            <div class="rounded-lg bg-pending/15 px-4 py-3 text-sm text-zinc-900 dark:text-white">
                                <p class="font-semibold text-pending-ink">Left pending on {{ $previous->work_date->format('D j M') }} by {{ $previous->user->name }}</p>
                                <p class="mt-1">{{ $previous->remark }}</p>
                                <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $previous->user->phone }}</p>
                            </div>
                        @elseif ($activity->updates->isEmpty())
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">No updates yet.</p>
                        @endif

                        @foreach ($activity->updates as $update)
                            <div wire:key="update-{{ $update->id }}" class="flex gap-4">
                                <time datetime="{{ $update->created_at->toIso8601String() }}" class="w-12 shrink-0 font-semibold text-zinc-900 dark:text-white">
                                    {{ $update->created_at->format('H:i') }}
                                </time>

                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="text-zinc-700 dark:text-zinc-200">
                                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $update->user->name }}</span>
                                        marked it
                                        <span class="font-semibold {{ $update->status === \App\Enums\ActivityStatus::Done ? 'text-done' : 'text-pending-ink' }}">{{ strtolower($update->status->label()) }}</span>
                                        @if (! $update->created_at->isSameDay($update->work_date))
                                            on {{ $update->created_at->format('D j M') }}
                                        @endif
                                    </p>

                                    @if ($update->remark)
                                        <p class="mt-1 text-base break-words text-zinc-900 dark:text-white">{{ $update->remark }}</p>
                                    @endif

                                    <p class="mt-1.5 flex flex-wrap gap-x-4 text-zinc-500 dark:text-zinc-400">
                                        @foreach (array_filter([$update->user->job_title, $update->user->staff_id, $update->user->phone]) as $detail)
                                            <span>{{ $detail }}</span>
                                        @endforeach
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    @endforeach

    {{-- The update window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-lg">
        <form wire:submit="saveUpdate" class="space-y-6">
            <div class="pe-8">
                <flux:heading size="lg">Update activity</flux:heading>
                <flux:text class="mt-1">{{ $this->activities->find($activityId)?->title }}</flux:text>
            </div>

            <flux:radio.group wire:model="status" label="Status">
                @foreach (\App\Enums\ActivityStatus::cases() as $option)
                    <flux:radio value="{{ $option->value }}" label="{{ $option->label() }}" />
                @endforeach
            </flux:radio.group>

            <flux:textarea wire:model="remark" label="Remark (needed if pending)" rows="3" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save update</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
