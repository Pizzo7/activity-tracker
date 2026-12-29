<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Activities" description="The checklist that appears on the daily board every day.">
        <flux:button variant="primary" icon="plus" wire:click="create">Add activity</flux:button>
    </x-page-header>

    <x-panel class="mt-6">
        @if ($this->total === 0)
            <p class="py-10 text-center text-zinc-600 dark:text-zinc-300">No activities yet. Add the first one to start the daily checklist.</p>
        @else
            {{-- Search and filters. The list changes as soon as one of them changes. --}}
            <div class="activity-filters">
                <flux:input type="search" label="Search" icon="magnifying-glass" placeholder="Title or description" wire:model.live.debounce.300ms="search" />

                <flux:select label="Job title" wire:model.live="jobTitle">
                    <flux:select.option value="">All job titles</flux:select.option>
                    <flux:select.option value="{{ \App\Models\Activity::EVERYONE }}">Everyone</flux:select.option>
                    @foreach ($this->jobTitles as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Added" wire:model.live="added">
                    <flux:select.option value="">Any time</flux:select.option>
                    @foreach ($this::ADDED as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Show" wire:model.live="show">
                    <flux:select.option value="">All activities</flux:select.option>
                    @foreach ($this::SHOW as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Order" wire:model.live="sort">
                    @foreach ($this::SORT as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="mt-4 flex min-h-8 items-center justify-between gap-4 text-sm text-zinc-600 dark:text-zinc-300">
                <p role="status">
                    {{ $this->activities->total() === $this->total ? $this->total : $this->activities->total().' of '.$this->total }}
                    {{ Str::plural('activity', $this->total) }}
                </p>
                @if ($search || $jobTitle || $added || $show)
                    <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
                @endif
            </div>

            <div class="fades-while-loading mt-2">
                {{-- Column names, for wide screens only --}}
                <div class="list-head activity-row" aria-hidden="true">
                    <span>Activity</span>
                    <span>Job title</span>
                    <span>Added</span>
                    <span>Last update</span>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->activities as $activity)
                        <article wire:key="activity-{{ $activity->id }}" class="list-row activity-row opens-details">
                            <div class="min-w-0">
                                <h2 class="font-medium wrap-break-word text-zinc-900 dark:text-white">
                                    <a href="{{ route('activities.show', $activity) }}" wire:navigate class="row-link">{{ $activity->title }}</a>
                                    @unless ($activity->is_active)
                                        <span class="ms-1 inline-block rounded-md bg-pending/25 px-2 py-0.5 text-xs font-medium text-pending-ink">Switched off</span>
                                    @endunless
                                </h2>
                                @if ($activity->description)
                                    <p class="mt-0.5 line-clamp-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $activity->description }}</p>
                                @endif
                            </div>

                            <p class="text-sm wrap-break-word text-zinc-600 dark:text-zinc-300">
                                <span class="lg:hidden">For</span>
                                <span class="text-zinc-900 dark:text-white">{{ $activity->jobTitle->name ?? 'Everyone' }}</span>
                            </p>

                            <p class="text-sm text-zinc-600 dark:text-zinc-300">
                                <span class="lg:hidden">Added</span>
                                <span class="text-zinc-900 lg:block dark:text-white">{{ $activity->created_at->format('j M Y') }}</span>
                                {{ $activity->creator ? 'by '.$activity->creator->name : '' }}
                            </p>

                            <p class="text-sm text-zinc-600 dark:text-zinc-300">
                                @if ($activity->latestUpdate)
                                    <span class="lg:hidden">Last updated</span>
                                    <span class="text-zinc-900 lg:block dark:text-white">{{ $activity->latestUpdate->created_at->format('j M, H:i') }}</span>
                                    by {{ $activity->latestUpdate->user->name }}
                                @else
                                    Never updated
                                @endif
                            </p>

                            <div class="above-row-link flex gap-1">
                                <x-icon-button icon="eye" name="Details" :of="$activity->title" :href="route('activities.show', $activity)" wire:navigate />
                                <x-icon-button icon="pencil-square" name="Edit" :of="$activity->title" wire:click="edit({{ $activity->id }})" />
                                @if ($activity->is_active)
                                    <x-ask-first
                                        :question="'Switch off '.$activity->title.'?'"
                                        text="It leaves the daily board. If its work is still pending, it stays there until someone marks it done. Its history is kept."
                                        yes="Yes, switch off"
                                        :run="'toggleActive('.$activity->id.')'"
                                    >
                                        <x-icon-button icon="power" name="Switch off" :of="$activity->title" />
                                    </x-ask-first>
                                @else
                                    <x-icon-button icon="power" name="Switch on" :of="$activity->title" wire:click="toggleActive({{ $activity->id }})" />
                                @endif
                                {{-- Only an activity without any history can be deleted. --}}
                                @unless ($activity->latestUpdate)
                                    <x-ask-first
                                        :question="'Delete '.$activity->title.'?'"
                                        text="You cannot undo this. It has no updates, so no history is lost."
                                        yes="Yes, delete"
                                        :run="'delete('.$activity->id.')'"
                                    >
                                        <x-icon-button icon="trash" name="Delete" :of="$activity->title" />
                                    </x-ask-first>
                                @endunless
                            </div>
                        </article>
                    @empty
                        <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">No activity matches your search.</p>
                    @endforelse
                </div>
            </div>

            @if ($this->activities->hasPages())
                <flux:pagination :paginator="$this->activities" />
            @endif
        @endif
    </x-panel>

    <x-recent-changes :changes="$this->recentChanges" />

    {{-- The add/edit window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $activityId === null ? 'Add activity' : 'Edit activity' }}</flux:heading>

            <flux:input wire:model="title" label="Title" placeholder="For example, Check SMS gateway connectivity" maxlength="150" required />

            <flux:select wire:model="doneBy" label="Job title" description:trailing="This is the category of the activity. Only people with this job title see it. New ones are added on the Job titles page." required>
                <flux:select.option value="">Choose who does this work</flux:select.option>
                <flux:select.option value="{{ \App\Models\Activity::EVERYONE }}">Everyone</flux:select.option>
                @foreach ($this->jobTitles as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea wire:model="description" label="What to do (optional)" placeholder="For example, confirm that the gateway responds and note any timeouts." rows="4" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save activity</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
