<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Staff" description="The people who can log in and update activities.">
        <flux:modal.trigger name="job-titles">
            <flux:button icon="briefcase">Job titles</flux:button>
        </flux:modal.trigger>
        <flux:button variant="primary" icon="plus" wire:click="create">Add person</flux:button>
    </x-page-header>

    <x-panel class="mt-6">
        {{-- Search and filters. The list changes as soon as one of them changes. --}}
        <div class="grid grid-cols-2 gap-x-3 gap-y-4 md:grid-cols-[2fr_1.3fr_1fr]">
            <div class="max-md:col-span-2">
                <flux:input type="search" label="Search" icon="magnifying-glass" placeholder="Name, staff ID, email or phone" wire:model.live.debounce.300ms="search" />
            </div>

            <flux:select label="Job title" wire:model.live="withJobTitle">
                <flux:select.option value="">All job titles</flux:select.option>
                @foreach ($this->jobTitles as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select label="Role" wire:model.live="withRole">
                <flux:select.option value="">All roles</flux:select.option>
                @foreach (\App\Models\User::ROLES as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="mt-4 flex min-h-8 items-center justify-between gap-4 text-sm text-zinc-600 dark:text-zinc-300">
            <p role="status">
                {{ $this->people->count() === $this->total ? $this->total : $this->people->count().' of '.$this->total }}
                {{ Str::plural('person', $this->total) }}
            </p>
            @if ($search || $withJobTitle || $withRole)
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
            @endif
        </div>

        <div class="fades-while-loading mt-2 divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            {{-- Column names, for wide screens only --}}
            <div class="staff-row staff-row-names py-2.5 text-sm text-zinc-600 dark:text-zinc-300" aria-hidden="true">
                <span>Person</span>
                <span>Staff ID</span>
                <span>Contact</span>
                <span>Role</span>
            </div>

            @forelse ($this->people as $person)
                <article wire:key="person-{{ $person->id }}" class="staff-row py-3.5">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <flux:avatar :name="$person->name" :initials="$person->initials()" />
                        <div class="min-w-0">
                            <h2 class="font-semibold break-words text-zinc-900 dark:text-white">{{ $person->name }}</h2>
                            <p class="text-sm break-words text-zinc-600 dark:text-zinc-300">{{ $person->jobTitle?->name ?? 'No job title' }}</p>
                        </div>
                    </div>

                    <p class="text-sm text-zinc-900 dark:text-white">{{ $person->staff_id }}</p>

                    <div class="min-w-0 text-sm text-zinc-600 dark:text-zinc-300">
                        <p class="break-words">{{ $person->email }}</p>
                        <p>{{ $person->phone }}</p>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <flux:badge size="sm" :color="$person->isAdmin() ? 'green' : 'zinc'">{{ \App\Models\User::ROLES[$person->role] }}</flux:badge>
                        @unless ($person->is_active)
                            <span class="inline-block rounded-md bg-pending/25 px-2 py-1 text-xs font-medium text-pending-ink">Switched off</span>
                        @endunless
                    </div>

                    <div class="flex gap-1">
                        <flux:button size="sm" wire:click="edit({{ $person->id }})" aria-label="Edit {{ $person->name }}">Edit</flux:button>
                        @unless ($person->is(auth()->user()))
                            <flux:button size="sm" variant="ghost" wire:click="toggleActive({{ $person->id }})" aria-label="{{ $person->is_active ? 'Switch off' : 'Switch on' }} {{ $person->name }}">
                                {{ $person->is_active ? 'Switch off' : 'Switch on' }}
                            </flux:button>
                        @endunless
                    </div>
                </article>
            @empty
                <p class="py-10 text-center text-sm text-zinc-600 dark:text-zinc-300">Nobody matches this search.</p>
            @endforelse
        </div>
    </x-panel>

    <x-recent-changes :changes="$this->recentChanges" />

    {{-- The add/edit window. It opens when $showForm is true. --}}
    <flux:modal wire:model.self="showForm" class="w-full max-w-xl">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $userId === null ? 'Add person' : 'Edit person' }}</flux:heading>

            <div class="grid items-start gap-5 sm:grid-cols-2">
                <flux:input wire:model="name" label="Full name" placeholder="For example, Esi Addo" required />
                <flux:input wire:model="email" label="Email address" placeholder="name@company.com" type="email" autocomplete="off" required />
                @if ($staffIdIsFixed)
                    <flux:input wire:model="staffId" label="Staff ID" disabled description:trailing="Fixed, because it stands next to this person's updates." />
                @else
                    <flux:input wire:model="staffId" label="Staff ID" placeholder="For example, AS-0004" required />
                @endif
                <flux:input wire:model="phone" label="Phone" placeholder="For example, 024 123 4567" type="tel" required />
                <flux:select wire:model="jobTitleId" label="Job title" required>
                    <flux:select.option value="">Choose a job title</flux:select.option>
                    @foreach ($this->jobTitles as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="role" label="Role" :disabled="$userId === auth()->id()">
                    @foreach (\App\Models\User::ROLES as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            @if ($userId === null)
                <p class="text-sm text-zinc-600 dark:text-zinc-300">We email this person a temporary password. They choose their own when they first sign in.</p>
            @elseif ($userId !== auth()->id())
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">Can this person not sign in?</p>
                    <flux:button type="button" size="sm" wire:click="resetPassword({{ $userId }})" wire:confirm="Send a new temporary password? The old password stops working at once.">Send a new password</flux:button>
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showForm', false)">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save person</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Opens only when the email could not be sent. Closing it removes the password from the page. --}}
    <flux:modal wire:model.self="showTemporaryPassword" wire:close="closeTemporaryPassword" class="w-full max-w-md">
        <div class="space-y-5">
            <flux:heading size="lg">Give these details to the person</flux:heading>
            <p class="text-sm text-zinc-600 dark:text-zinc-300">We could not send the email, so pass these on yourself. You can see this password only once.</p>

            <flux:input label="Email address" :value="$temporaryPasswordEmail" readonly copyable />
            <flux:input label="Temporary password" :value="$temporaryPassword" readonly copyable />

            <p class="text-sm text-zinc-600 dark:text-zinc-300">It works for {{ \App\Models\User::TEMPORARY_PASSWORD_DAYS }} days. They choose their own password when they sign in.</p>

            <div class="flex justify-end">
                <flux:button variant="primary" wire:click="closeTemporaryPassword">Done</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="job-titles" class="w-full max-w-lg">
        <livewire:staff.manage-job-titles />
    </flux:modal>
</section>
