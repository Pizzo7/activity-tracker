{{-- Shown when an activity has no update for the day. It also says when days before were missed. --}}
@props(['activity', 'previous', 'day'])

No update yet
@if ($previous === null && $activity->created_at->lt($day))
    <span class="block font-medium text-pending-ink">Nobody has updated this before.</span>
@elseif ($previous?->work_date->lt($day->subDay()))
    <span class="block font-medium text-pending-ink">No update since {{ $previous->work_date->format('D j M') }}.</span>
@endif
