@php
    [$active, $inactive] = $this->people->partition(fn ($person) => $person->is_active);
@endphp

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Staff" description="The people who can log in and update activities.">
        <flux:button variant="primary" icon="plus" wire:click="create">Add person</flux:button>
    </x-page-header>

    @foreach (['Can log in' => $active, 'Switched off' => $inactive] as $heading => $people)
        @continue($people->isEmpty())

        <x-panel class="mt-6">
            <x-section-heading :title="$heading" :count="$people->count()" :color="$loop->first ? 'done' : 'off'" />

            <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @foreach ($people as $person)
                    <li wire:key="person-{{ $person->id }}" class="grid items-center gap-x-8 gap-y-3 py-4 md:grid-cols-[4fr_4fr_auto]">
                        <div class="flex min-w-0 items-center gap-4">
                            <flux:avatar :name="$person->name" :initials="$person->initials()" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold text-zinc-900 dark:text-white">
                                    {{ $person->name }}
                                    @if ($person->isAdmin())
                                        <flux:badge size="sm" color="green">Admin</flux:badge>
                                    @endif
                                </div>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $person->job_title }}</p>
                            </div>
                        </div>

                        <div class="min-w-0 text-sm text-zinc-600 dark:text-zinc-300">
                            <p class="truncate">{{ $person->email }}</p>
                            <p class="flex flex-wrap gap-x-4">
                                <span>{{ $person->staff_id }}</span>
                                <span>{{ $person->phone }}</span>
                            </p>
                        </div>

                        <div class="flex gap-2 md:w-44">
                            <flux:button size="sm" wire:click="edit({{ $person->id }})">Edit</flux:button>
                            @unless ($person->is(auth()->user()))
                                <flux:button size="sm" variant="ghost" wire:click="toggleActive({{ $person->id }})">
                                    {{ $person->is_active ? 'Switch off' : 'Switch on' }}
                                </flux:button>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endforeach

    <x-recent-changes :changes="$this->recentChanges" />

    {{-- The add/edit window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-xl">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $userId === null ? 'Add person' : 'Edit person' }}</flux:heading>

            <div class="grid items-start gap-5 sm:grid-cols-2">
                <flux:input wire:model="name" label="Full name" required />
                <flux:input wire:model="email" label="Email address" type="email" autocomplete="off" required />
                <flux:input wire:model="staffId" label="Staff ID" required />
                <flux:input wire:model="phone" label="Phone" type="tel" required />
                <flux:input wire:model="jobTitle" label="Job title" required />
                <flux:select wire:model="role" label="Role" :disabled="$userId === auth()->id()">
                    @foreach (\App\Models\User::ROLES as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:input
                wire:model="password"
                :label="$userId === null ? 'First password' : 'New password (leave empty to keep the old one)'"
                type="password"
                autocomplete="new-password"
                viewable
                :required="$userId === null"
            />

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save person</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
