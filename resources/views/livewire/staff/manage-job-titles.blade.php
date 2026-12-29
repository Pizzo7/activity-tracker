<div class="space-y-5">
    <div class="pe-8">
        <flux:heading size="lg">Job titles</flux:heading>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">What people do in the organisation. It does not change what they can do in this app; their role does that.</p>
    </div>

    <form wire:submit="save">
        <flux:field>
            <flux:label>{{ $jobTitleId === null ? 'New job title' : 'New name' }}</flux:label>
            <div class="flex gap-2">
                <flux:input wire:model="name" placeholder="For example, Database Administrator" maxlength="100" />
                <flux:button type="submit" variant="primary">{{ $jobTitleId === null ? 'Add' : 'Save' }}</flux:button>
                @if ($jobTitleId !== null)
                    <flux:button type="button" variant="ghost" wire:click="cancel">Cancel</flux:button>
                @endif
            </div>
            <flux:error name="name" />
        </flux:field>
    </form>

    <ul class="max-h-80 divide-y divide-zinc-200 overflow-y-auto border-y border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($this->jobTitles as $jobTitle)
            <li wire:key="job-title-{{ $jobTitle->id }}" class="flex items-center justify-between gap-4 py-2.5">
                <div class="min-w-0">
                    <p class="font-medium wrap-break-word text-zinc-900 dark:text-white">{{ $jobTitle->name }}</p>
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $jobTitle->users_count === 0 ? 'Nobody' : $jobTitle->users_count.' '.Str::plural('person', $jobTitle->users_count) }}</p>
                </div>
                <div class="flex shrink-0 gap-1">
                    <x-icon-button icon="pencil-square" name="Rename" :of="$jobTitle->name" wire:click="edit({{ $jobTitle->id }})" />
                    {{-- A title that someone has cannot be removed. --}}
                    @if ($jobTitle->users_count === 0)
                        <x-ask-first
                            :question="'Remove '.$jobTitle->name.'?'"
                            text="Nobody has this job title, so no person changes."
                            yes="Yes, remove"
                            :run="'delete('.$jobTitle->id.')'"
                        >
                            <x-icon-button icon="trash" name="Remove" :of="$jobTitle->name" />
                        </x-ask-first>
                    @endif
                </div>
            </li>
        @empty
            <li class="py-6 text-center text-sm text-zinc-600 dark:text-zinc-300">No job titles yet. Add the first one above.</li>
        @endforelse
    </ul>
</div>
