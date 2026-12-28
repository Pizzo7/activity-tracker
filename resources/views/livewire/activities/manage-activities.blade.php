<section class="mx-auto w-full max-w-6xl space-y-6">
    {{-- Page heading and the "Add" button --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Activities</h1>
            <p class="mt-2 text-zinc-600 dark:text-zinc-300">The daily checklist for the support team.</p>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="create">Add activity</flux:button>
    </div>

    {{-- The list of activities --}}
    <div class="divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($this->activities as $activity)
            <div wire:key="activity-{{ $activity->id }}" class="flex flex-wrap items-start justify-between gap-4 py-5">
                <div class="min-w-0 flex-1 basis-72">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:heading level="2">{{ $activity->title }}</flux:heading>

                        @if ($activity->is_active)
                            <flux:badge size="sm" color="green">On</flux:badge>
                        @else
                            <flux:badge size="sm" color="zinc">Off</flux:badge>
                        @endif
                    </div>

                    @if ($activity->description)
                        <flux:text class="mt-1">{{ $activity->description }}</flux:text>
                    @endif

                    @if ($activity->creator)
                        <flux:text size="sm" class="mt-2">Added by {{ $activity->creator->name }}</flux:text>
                    @endif
                </div>

                <div class="flex gap-2">
                    <flux:button size="sm" wire:click="edit({{ $activity->id }})">Edit</flux:button>
                    <flux:button size="sm" variant="ghost" wire:click="toggleActive({{ $activity->id }})">
                        {{ $activity->is_active ? 'Switch off' : 'Switch on' }}
                    </flux:button>
                </div>
            </div>
        @empty
            <div class="p-10 text-center">
                <flux:text>No activities yet. Add the first one to start the daily checklist.</flux:text>
            </div>
        @endforelse
    </div>

    {{-- The add/edit window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $activityId === null ? 'Add activity' : 'Edit activity' }}</flux:heading>

            <flux:input wire:model="title" label="Title" maxlength="150" required />

            <flux:textarea wire:model="description" label="What to do (optional)" rows="4" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
