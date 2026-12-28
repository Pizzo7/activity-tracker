<x-settings.layout heading="Profile" subheading="Colleagues see your name and phone number next to every update you make.">
    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="name" label="Full name" required autocomplete="name" />
        <flux:input wire:model="phone" label="Phone" type="tel" required autocomplete="tel" />

        <flux:button variant="primary" type="submit">Save profile</flux:button>
    </form>

    <dl class="mt-8 grid gap-4 border-t border-zinc-200 pt-6 text-sm sm:grid-cols-2 dark:border-zinc-700">
        @foreach (['Email address' => auth()->user()->email, 'Staff ID' => auth()->user()->staff_id, 'Job title' => auth()->user()->job_title] as $label => $value)
            <div>
                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                <dd class="mt-0.5 font-medium break-words text-zinc-900 dark:text-white">{{ $value ?? 'Not set' }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-300">Ask an admin if any of these need to change.</p>
</x-settings.layout>
