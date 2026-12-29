@php
    $user = auth()->user();
@endphp

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Profile" description="Your phone number and your work details." />

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-settings.section title="Phone number" description="Colleagues see it next to your updates, so they can call you at handover.">
            <form wire:submit="save">
                <flux:field>
                    <flux:label class="sr-only">Phone number</flux:label>
                    <div class="flex gap-3">
                        <flux:input wire:model="phone" icon="phone" placeholder="For example, 024 123 4567" type="tel" required autocomplete="tel" class="max-w-xs" />
                        <flux:button variant="primary" type="submit">Save</flux:button>
                    </div>
                    <flux:error name="phone" />
                </flux:field>
            </form>
        </x-settings.section>

        <x-settings.section
            title="Work details"
            :description="$user->isAdmin() ? 'Your name appears on every update you make.' : 'Something wrong? An admin can change these for you.'"
        >
            @if ($user->isAdmin())
                <x-slot:action>
                    <flux:button size="sm" :href="route('staff.index', ['edit' => $user->id])" wire:navigate>Edit my details</flux:button>
                </x-slot:action>
            @endif

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                @foreach (['Full name' => $user->name, 'Email address' => $user->email, 'Staff ID' => $user->staff_id, 'Job title' => $user->jobTitle?->name] as $label => $value)
                    <div class="min-w-0">
                        <dt class="text-sm text-zinc-600 dark:text-zinc-300">{{ $label }}</dt>
                        <dd class="mt-0.5 font-medium wrap-break-word text-zinc-900 dark:text-white">{{ $value ?? 'Not set' }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-settings.section>
    </div>
</section>
