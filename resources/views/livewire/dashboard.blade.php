@php
    $total = $this->activities->count();
    $pending = $this->pending->count();
    $done = $total - $pending;
    $notShown = $pending - App\Livewire\Dashboard::PENDING_SHOWN;
    $late = $this->pending->whereIn('id', $this->leftPending->keys())->count();
@endphp

{{-- The dashboard refreshes itself every 30 seconds. --}}
<section class="mx-auto w-full max-w-6xl space-y-6" wire:poll.30s="refreshDashboard">
    {{-- The menu already shows which page this is, so the title is only for screen readers. --}}
    <h1 class="sr-only">Dashboard</h1>

    {{-- 1. Today in four numbers --}}
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Activities" :value="$total" note="on today's list" icon="clipboard-document-list" />
        <x-stat-card label="Pending" :value="$pending" :note="$late.' from earlier days'" icon="clock" color="pending" />
        <x-stat-card label="Done" :value="round($done / max($total, 1) * 100).'%'" :note="$done.' of '.$total.' done'" icon="check-circle" color="done" />
        <x-stat-card label="Staff" :value="$this->staff['total']" :note="trans_choice('{1} :count person updated today|[0,*] :count people updated today', $this->staff['withUpdates'])" icon="users" />
    </dl>

    <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
        {{-- 2. What still needs someone. Each row opens that activity on the daily board. --}}
        <x-panel>
            <h2 class="text-xl font-bold text-zinc-900 dark:text-white">Needs attention</h2>
            <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">Still pending. Work from earlier days comes first.</p>

            <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @forelse ($this->pending->take(App\Livewire\Dashboard::PENDING_SHOWN) as $activity)
                    @php
                        $today = $activity->updates->last();
                        $earlier = $this->leftPending->get($activity->id);
                    @endphp

                    <li wire:key="pending-{{ $activity->id }}">
                        <a href="{{ route('board') }}#activity-{{ $activity->id }}" class="group flex items-center gap-4 py-3.5">
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-zinc-900 group-hover:underline dark:text-white">{{ $activity->title }}</span>
                                <span class="mt-0.5 block text-sm wrap-break-word text-zinc-600 dark:text-zinc-300">
                                    @if ($today)
                                        {{ $today->user->name }}: {{ $today->remark }}
                                    @elseif ($earlier)
                                        <span class="font-medium text-pending-ink">Since {{ $earlier->work_date->format('D j M') }}.</span>
                                        {{ $earlier->user->name }}: {{ $earlier->remark }}
                                    @else
                                        <x-no-update-yet :$activity :previous="$this->previousUpdates->get($activity->id)" :day="today()" />
                                    @endif
                                </span>
                            </span>
                            <flux:icon.chevron-right variant="micro" class="shrink-0 text-zinc-500 dark:text-zinc-400" />
                        </a>
                    </li>
                @empty
                    <li>
                        @if ($total === 0)
                            <x-no-activities />
                        @else
                            <p class="py-6 text-sm text-zinc-600 dark:text-zinc-300">Nothing is pending. Everything is done for today.</p>
                        @endif
                    </li>
                @endforelse
            </ul>

            @if ($notShown > 0)
                <a href="{{ route('board') }}" wire:navigate class="block border-t border-zinc-200 pt-3.5 text-sm font-medium text-zinc-900 underline underline-offset-4 dark:border-zinc-700 dark:text-white">
                    See {{ $notShown }} more on the daily board
                </a>
            @endif
        </x-panel>

        {{-- 3. How the week went. Each day opens on the daily board. --}}
        <x-panel class="flex flex-col">
            <h2 class="text-xl font-bold text-zinc-900 dark:text-white">Last 7 days</h2>
            <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">Activities done each day.</p>

            <ul class="mt-4 flex flex-1 flex-col justify-between gap-1">
                @foreach ($this->week as $row)
                    <li>
                        <a href="{{ route('board', ['date' => $row['day']->toDateString()]) }}" wire:navigate class="group flex items-center gap-3 py-1.5 text-sm">
                            <span class="w-20 shrink-0 text-zinc-900 group-hover:underline dark:text-white">{{ $row['day']->isToday() ? 'Today' : $row['day']->format('D j M') }}</span>
                            <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-600" aria-hidden="true">
                                <span class="block h-full rounded-full bg-done" style="width: {{ round($row['done'] / max($row['total'], 1) * 100) }}%"></span>
                            </span>
                            <span class="w-12 shrink-0 text-end text-zinc-600 dark:text-zinc-300">{{ $row['done'] }} of {{ $row['total'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    </div>
</section>
