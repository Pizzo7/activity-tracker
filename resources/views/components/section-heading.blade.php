{{-- A heading for a group of rows, with a coloured mark and a count. Colours: done, pending or off. --}}
@props(['title', 'count', 'color' => 'done'])

<h2 class="flex items-center gap-2.5 text-lg font-semibold text-zinc-900 dark:text-white">
    <span
        aria-hidden="true"
        @class([
            'h-5 w-1.5 rounded-sm',
            'bg-done' => $color === 'done',
            'bg-pending' => $color === 'pending',
            'bg-zinc-400' => $color === 'off',
        ])
    ></span>
    {{ $title }}
    <span class="font-normal text-zinc-500 dark:text-zinc-400">{{ $count }}</span>
</h2>
