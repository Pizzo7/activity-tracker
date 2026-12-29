{{-- One number of the summary, with its name and a short note. Colours: plain, pending or done. --}}
@props(['label', 'value', 'note', 'icon', 'color' => 'plain'])

<div class="rounded-xl bg-white p-4 ring-1 ring-zinc-200 sm:p-5 dark:bg-zinc-800 dark:ring-zinc-700">
    <dt class="flex items-center justify-between gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-300">
        {{ $label }}
        <span
            @class([
                'grid size-9 shrink-0 place-items-center rounded-lg',
                'bg-zinc-100 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200' => $color === 'plain',
                'bg-pending/20 text-pending-ink' => $color === 'pending',
                'bg-done/10 text-done' => $color === 'done',
            ])
        >
            <flux:icon :name="$icon" class="size-5" />
        </span>
    </dt>
    <dd class="mt-1 text-3xl font-bold text-zinc-900 dark:text-white">{{ $value }}</dd>
    <dd class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $note }}</dd>
</div>
