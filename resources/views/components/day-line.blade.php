{{--
    The day line: one lane for each person, from 00:00 to 24:00, with a mark for every update.
    It shows at a glance who worked when. The full details are in the logbook below it.

    $lanes: a list of ['name' => ..., 'marks' => [['minute' => 0 to 1440, 'done' => true/false, 'label' => ...]]]
    $now:   the current minute of the day, or null when the day is not today
--}}
@props(['lanes', 'now' => null])

<div {{ $attributes->class('text-sm') }}>
    @foreach ($lanes as $lane)
        <div class="flex items-center gap-4">
            <div class="w-24 shrink-0 truncate font-medium sm:w-32">{{ $lane['name'] }}</div>

            <div class="relative h-10 flex-1">
                <div class="absolute inset-x-0 top-1/2 h-px bg-current opacity-25"></div>

                @if ($now !== null)
                    <div class="absolute inset-y-0 w-px bg-current opacity-60" style="left: {{ round($now / 14.4, 2) }}%"></div>
                @endif

                @foreach ($lane['marks'] as $mark)
                    <span
                        title="{{ $mark['label'] }}"
                        class="absolute top-1/2 h-6 w-1.5 -translate-x-1/2 -translate-y-1/2 rounded-sm {{ $mark['done'] ? 'bg-done' : 'bg-pending' }}"
                        style="left: {{ round($mark['minute'] / 14.4, 2) }}%"
                    ></span>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- The hours --}}
    <div class="flex gap-4 opacity-75" aria-hidden="true">
        <div class="w-24 shrink-0 sm:w-32"></div>
        <div class="flex flex-1 justify-between text-xs">
            @foreach (['00:00', '06:00', '12:00', '18:00', '24:00'] as $hour)
                <span @class(['flex w-0', 'justify-end' => $loop->last, 'justify-center' => ! $loop->first && ! $loop->last, 'max-sm:hidden' => $loop->even])>{{ $hour }}</span>
            @endforeach
        </div>
    </div>
</div>
