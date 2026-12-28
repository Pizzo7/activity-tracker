@php
    // An activity is done when its LAST update of the day says done. No update yet means pending.
    [$done, $pending] = $this->activities->partition(
        fn ($activity) => $activity->updates->last()?->status === \App\Enums\ActivityStatus::Done
    );
    $total = $this->activities->count();
    $percent = $total > 0 ? (int) round($done->count() / $total * 100) : 0;
@endphp

{{-- The board refreshes itself every 30 seconds, so everyone sees new updates. --}}
<section class="mx-auto w-full max-w-4xl space-y-6" wire:poll.30s>
    {{-- Heading and day picker --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Daily board</flux:heading>
            <flux:text class="mt-1">{{ $this->day->format('l, j F Y') }}</flux:text>
        </div>

        <div class="flex items-center gap-2">
            <flux:button icon="chevron-left" aria-label="Previous day" wire:click="$set('date', '{{ $this->day->subDay()->toDateString() }}')" />
            <flux:input type="date" aria-label="Choose a day" wire:model.live="date" max="{{ today()->toDateString() }}" />
            <flux:button icon="chevron-right" aria-label="Next day" :disabled="$this->day->isToday()" wire:click="$set('date', '{{ $this->day->addDay()->toDateString() }}')" />
        </div>
    </div>

    {{-- Progress for the day --}}
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:heading>{{ $done->count() }} of {{ $total }} done</flux:heading>
            <flux:text>{{ $pending->count() }} pending</flux:text>
        </div>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700" aria-hidden="true">
            <div class="h-full rounded-full bg-green-600 dark:bg-green-500" style="width: {{ $percent }}%"></div>
        </div>
    </div>

    @unless ($this->isOpen)
        <flux:text>This day is closed. You can read it, but not change it.</flux:text>
    @endunless

    @if ($total === 0)
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:text>There were no activities on this day.</flux:text>
        </div>
    @endif

    {{-- Pending first, because that is what the next person needs to see --}}
    @foreach (['Pending' => $pending, 'Done' => $done] as $heading => $activities)
        @continue($activities->isEmpty())

        <div class="space-y-3">
            <flux:heading size="lg" level="2">{{ $heading }} ({{ $activities->count() }})</flux:heading>

            @foreach ($activities as $activity)
                @php($previous = $this->previousUpdates->get($activity->id))

                <article
                    wire:key="activity-{{ $activity->id }}"
                    class="rounded-xl border p-4 {{ $heading === 'Pending' ? 'border-amber-400 dark:border-amber-500/60' : 'border-zinc-200 dark:border-zinc-700' }}"
                >
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0 flex-1 basis-72">
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:heading level="3">{{ $activity->title }}</flux:heading>
                                <flux:badge size="sm" color="{{ $heading === 'Pending' ? 'amber' : 'green' }}">{{ $heading }}</flux:badge>
                            </div>

                            @if ($activity->description)
                                <flux:text class="mt-1">{{ $activity->description }}</flux:text>
                            @endif
                        </div>

                        @if ($this->isOpen)
                            <flux:button size="sm" wire:click="startUpdate({{ $activity->id }})">Update</flux:button>
                        @endif
                    </div>

                    {{-- Work left pending on an earlier day, shown until someone updates it --}}
                    @if ($activity->updates->isEmpty() && $previous?->status === \App\Enums\ActivityStatus::Pending)
                        <div class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">
                            <p class="font-medium">Left pending on {{ $previous->work_date->format('D j M') }} by {{ $previous->user->name }}</p>
                            <p class="mt-1">{{ $previous->remark }}</p>
                        </div>
                    @endif

                    {{-- The story of the day: who, what and when --}}
                    @if ($activity->updates->isEmpty())
                        <flux:text class="mt-4">No updates yet.</flux:text>
                    @else
                        <ol class="mt-4 space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            @foreach ($activity->updates as $update)
                                <li wire:key="update-{{ $update->id }}" class="flex gap-4 text-sm">
                                    <time datetime="{{ $update->created_at->toIso8601String() }}" class="w-12 shrink-0 font-semibold tabular-nums text-zinc-900 dark:text-white">
                                        {{ $update->created_at->format('H:i') }}
                                    </time>
                                    <div class="min-w-0">
                                        <p class="text-zinc-900 dark:text-white">
                                            <span class="font-semibold">{{ $update->user->name }}</span>
                                            marked it {{ strtolower($update->status->label()) }}@if (! $update->created_at->isSameDay($update->work_date)) on {{ $update->created_at->format('D j M') }}@endif
                                        </p>
                                        @if ($update->remark)
                                            <p class="mt-1 break-words text-zinc-700 dark:text-zinc-300">{{ $update->remark }}</p>
                                        @endif
                                        <p class="mt-1 text-zinc-500 dark:text-zinc-400">
                                            {{ collect([$update->user->job_title, $update->user->staff_id, $update->user->phone])->filter()->join(' · ') }}
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </article>
            @endforeach
        </div>
    @endforeach

    {{-- The update window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-lg">
        <form wire:submit="saveUpdate" class="space-y-6">
            <div>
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
