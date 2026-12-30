<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Job titles" description="They decide which activities each person sees.">
        <flux:button variant="primary" icon="plus" wire:click="create">Add job title</flux:button>
    </x-page-header>

    <x-panel class="mt-6">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
            <flux:input type="search" class="sm:max-w-xs" icon="magnifying-glass" placeholder="Search job titles" aria-label="Search job titles" wire:model.live.debounce.300ms="search" />

            <p role="status" class="text-sm text-zinc-600 dark:text-zinc-300">
                {{ $this->jobTitles->total() }} {{ Str::plural('job title', $this->jobTitles->total()) }}
            </p>
        </div>

        <div class="fades-while-loading mt-4">
            {{-- Column names, for wide screens only --}}
            <div class="list-head job-title-row" aria-hidden="true">
                <span>Job title</span>
                <span>People</span>
                <span>Activities</span>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->jobTitles as $jobTitle)
                    <article wire:key="job-title-{{ $jobTitle->id }}" class="list-row job-title-row">
                        <h2 class="min-w-0 font-medium wrap-break-word text-zinc-900 dark:text-white">{{ $jobTitle->name }}</h2>

                        {{-- The numbers open the list of these people or activities. --}}
                        <p class="job-title-people text-sm">
                            <a href="{{ route('staff.index', ['withJobTitle' => $jobTitle->id]) }}" wire:navigate class="quiet-link">
                                {{ $jobTitle->users_count }} {{ Str::plural('person', $jobTitle->users_count) }}
                            </a>
                        </p>
                        <p class="job-title-activities text-sm">
                            <a href="{{ route('activities.index', ['jobTitle' => $jobTitle->id]) }}" wire:navigate class="quiet-link">
                                {{ $jobTitle->activities_count }} {{ Str::plural('activity', $jobTitle->activities_count) }}
                            </a>
                        </p>

                        <div class="job-title-buttons flex gap-1">
                            <x-icon-button icon="pencil-square" name="Rename" :of="$jobTitle->name" wire:click="edit({{ $jobTitle->id }})" />
                            {{-- A title that is still in use cannot be removed. --}}
                            @if ($jobTitle->users_count + $jobTitle->activities_count === 0)
                                <x-ask-first
                                    :question="'Remove '.$jobTitle->name.'?'"
                                    text="No person and no activity has this job title, so nothing else changes."
                                    yes="Yes, remove"
                                    :run="'delete('.$jobTitle->id.')'"
                                >
                                    <x-icon-button icon="trash" name="Remove" :of="$jobTitle->name" />
                                </x-ask-first>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">{{ $search === '' ? 'No job titles yet. Add the first one.' : 'No job title matches your search.' }}</p>
                @endforelse
            </div>

            @if ($this->jobTitles->hasPages())
                <flux:pagination :paginator="$this->jobTitles" />
            @endif
        </div>
    </x-panel>

    <x-recent-changes :changes="$this->recentChanges" />

    {{-- The add/rename window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $jobTitleId === null ? 'Add job title' : 'Rename job title' }}</flux:heading>

            <flux:input wire:model="name" label="Job title" placeholder="For example, Database Administrator" maxlength="100" required />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save job title</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
