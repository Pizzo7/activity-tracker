@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center">
    <h1 class="text-2xl leading-tight font-bold tracking-tight text-balance sm:text-[1.75rem] text-zinc-900 dark:text-white">{{ $title }}</h1>
    <p class="mt-2 text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
</div>
