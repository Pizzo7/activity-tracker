{{-- Shown on a new site, before the first activity is added. --}}
<div class="py-6 text-sm text-zinc-600 dark:text-zinc-300">
    <p>There are no activities yet.</p>
    @can('manage-activities')
        <flux:button class="mt-3" size="sm" variant="primary" icon="plus" :href="route('activities.index')" wire:navigate>Add the first activity</flux:button>
    @else
        <p class="mt-1">They appear here as soon as an admin adds one.</p>
    @endcan
</div>
