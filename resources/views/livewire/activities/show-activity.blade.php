<section class="mx-auto w-full max-w-6xl space-y-6">
    <x-page-header :title="$this->activity->title" :back="$backTo" />

    {{-- 1. The activity itself --}}
    <x-panel>
        <h2 class="text-xl font-bold text-zinc-900 dark:text-white">What to do</h2>
        <p class="mt-2 max-w-3xl wrap-break-word whitespace-pre-line text-zinc-700 dark:text-zinc-200">{{ $this->activity->description ?? 'No instructions.' }}</p>

        <dl class="details mt-6">
            <div>
                <dt>Today</dt>
                <dd>
                    @if ($this->statusToday)
                        <x-status-badge :status="$this->statusToday" />
                    @else
                        Not on today's board
                    @endif
                </dd>
            </div>
            <div>
                <dt>Job title</dt>
                <dd>{{ $this->activity->jobTitle->name ?? 'Everyone' }}</dd>
            </div>
            <div>
                <dt>Added</dt>
                <dd>{{ $this->activity->created_at->format('j M Y') }}{{ $this->activity->creator ? ' by '.$this->activity->creator->name : '' }}</dd>
            </div>
            <div>
                <dt>Daily board</dt>
                <dd>{{ $this->activity->is_active ? 'Switched on' : 'Switched off'.($this->activity->switched_off_at ? ' on '.$this->activity->switched_off_at->format('j M Y') : '') }}</dd>
            </div>
            @foreach ($this->totals as $label => $number)
                <div>
                    <dt>{{ $label }}</dt>
                    <dd>{{ number_format($number) }}</dd>
                </div>
            @endforeach
        </dl>
    </x-panel>

    {{-- 2. Every update ever made, with who made it --}}
    <x-panel>
        <h2 class="text-xl font-bold text-zinc-900 dark:text-white">History</h2>
        <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">Every update, newest first.</p>

        <div class="fades-while-loading mt-4">
            <div class="divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @forelse ($this->updates as $update)
                    <article id="update-{{ $update->id }}" wire:key="update-{{ $update->id }}" class="points-out history-row">
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $update->work_date->format('D j M Y') }}</p>
                            {{-- A night shift can save an update after midnight, so then the date is shown as well. --}}
                            <p class="mt-0.5">{{ $update->created_at->format($update->created_at->isSameDay($update->work_date) ? 'H:i' : 'j M, H:i') }}</p>
                        </div>

                        <div><x-status-badge :status="$update->status" /></div>

                        <p class="min-w-0 wrap-break-word whitespace-pre-line text-zinc-900 dark:text-white">{{ $update->remark ?? 'No remark' }}</p>

                        <x-person-details :person="$update->user" />
                    </article>
                @empty
                    <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">Nobody has updated this activity yet.</p>
                @endforelse
            </div>

            @if ($this->updates->hasPages())
                <flux:pagination :paginator="$this->updates" />
            @endif
        </div>
    </x-panel>
</section>
