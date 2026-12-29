@php
    [$active, $inactive] = $this->activities->partition(fn ($activity) => $activity->is_active);
@endphp

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Activities" description="The checklist that appears on the daily board every day.">
        <flux:input type="search" icon="magnifying-glass" aria-label="Search activities" placeholder="Search activities" wire:model.live.debounce.300ms="search" class="w-60" />
        <flux:button variant="primary" icon="plus" wire:click="create">Add activity</flux:button>
    </x-page-header>

    @if ($this->activities->isEmpty())
        <p class="mt-10 rounded-xl border border-dashed border-zinc-300 p-10 text-center text-zinc-600 dark:border-zinc-600 dark:text-zinc-300">
            {{ $search === '' ? 'No activities yet. Add the first one to start the daily checklist.' : 'No activity matches your search.' }}
        </p>
    @endif

    @foreach (['On the daily board' => $active, 'Switched off' => $inactive] as $heading => $activities)
        @continue($activities->isEmpty())

        <x-panel class="mt-6">
            <x-section-heading :title="$heading" :count="$activities->count()" :color="$loop->first ? 'done' : 'off'" />

            <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @foreach ($activities as $activity)
                    <li wire:key="activity-{{ $activity->id }}" class="grid items-start gap-x-8 gap-y-3 py-5 md:grid-cols-[5fr_3fr_auto]">
                        <div>
                            <h3 class="font-medium text-zinc-900 dark:text-white">{{ $activity->title }}</h3>
                            @if ($activity->description)
                                <p class="mt-1 max-w-prose text-sm text-zinc-600 dark:text-zinc-300">{{ $activity->description }}</p>
                            @endif
                        </div>

                        <p class="text-sm text-zinc-600 dark:text-zinc-300">
                            @if ($activity->latestUpdate)
                                Last updated {{ $activity->latestUpdate->created_at->format('j M, H:i') }}<br>
                                by {{ $activity->latestUpdate->user->name }}
                            @else
                                Never updated
                            @endif
                        </p>

                        <div class="flex gap-2 md:w-44">
                            <flux:button size="sm" wire:click="edit({{ $activity->id }})">Edit</flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="toggleActive({{ $activity->id }})">
                                {{ $activity->is_active ? 'Switch off' : 'Switch on' }}
                            </flux:button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endforeach

    <x-recent-changes :changes="$this->recentChanges" />

    {{-- The add/edit window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $activityId === null ? 'Add activity' : 'Edit activity' }}</flux:heading>

            <flux:input wire:model="title" label="Title" placeholder="For example, Check SMS gateway connectivity" maxlength="150" required />

            <flux:textarea wire:model="description" label="What to do (optional)" placeholder="For example, confirm that the gateway responds and note any timeouts." rows="4" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save activity</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
