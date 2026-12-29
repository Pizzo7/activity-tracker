{{-- "Done" in green or "Pending" in amber. The colours are dark enough to read easily. --}}
@props(['status'])

<span
    @class([
        'inline-block rounded-md px-2 py-1 text-xs font-medium',
        'bg-done/15 text-[#046b30] dark:text-done' => $status === \App\Enums\ActivityStatus::Done,
        'bg-pending/25 text-pending-ink' => $status === \App\Enums\ActivityStatus::Pending,
    ])
>{{ $status->label() }}</span>
