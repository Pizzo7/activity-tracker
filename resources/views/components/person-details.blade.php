{{-- Who made an update, and how to reach them. --}}
@props(['person'])

<div>
    <p class="font-medium text-zinc-900 dark:text-white">{{ $person->name }}</p>
    <p class="mt-0.5">{{ $person->jobTitle?->name }}</p>
    <p class="mt-0.5 flex flex-wrap gap-x-3">
        <span>{{ $person->staff_id }}</span>
        <span>{{ $person->phone }}</span>
    </p>
</div>
