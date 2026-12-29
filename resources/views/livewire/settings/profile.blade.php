@php
    $user = auth()->user();
@endphp

<x-settings.layout>
    {{-- Who you are, as your colleagues see you --}}
    <div class="flex items-center gap-5 py-8">
        <span class="top-bar-initials size-16! text-xl!" aria-hidden="true">{{ $user->initials() }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xl font-bold text-zinc-900 dark:text-white">
                {{ $user->name }}
                <flux:badge size="sm" color="green">{{ \App\Models\User::ROLES[$user->role] }}</flux:badge>
            </div>
            <p class="mt-0.5 break-words text-zinc-600 dark:text-zinc-300">{{ $user->job_title ?? $user->email }}</p>
        </div>
    </div>

    <x-settings.section title="Your phone number" description="Colleagues see it next to every update you make, so they can call you at handover.">
        <form wire:submit="save" class="space-y-6">
            <flux:input wire:model="phone" label="Phone" icon="phone" type="tel" required autocomplete="tel" class="max-w-sm" />

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit">Save phone number</flux:button>
            </div>
        </form>
    </x-settings.section>

    <x-settings.section title="Work details" description="Only an admin can change these. Ask one if something is wrong.">
        <dl class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach (['Full name' => $user->name, 'Email address' => $user->email, 'Staff ID' => $user->staff_id, 'Job title' => $user->job_title] as $label => $value)
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-0.5 py-3 first:pt-0 last:pb-0">
                    <dt class="text-sm text-zinc-600 dark:text-zinc-300">{{ $label }}</dt>
                    <dd class="flex items-center gap-2 font-medium break-words text-zinc-900 dark:text-white">
                        {{ $value ?? 'Not set' }}
                        <flux:icon.lock-closed variant="micro" class="text-zinc-400" />
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-settings.section>
</x-settings.layout>
