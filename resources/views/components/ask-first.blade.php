{{--
    Put this around a button that takes something away. A click does not run the action at once:
    it opens the "Are you sure?" window (components/are-you-sure.blade.php), and only "Yes" runs it.
    "run" is the method of the page, for example toggleActive(3).
--}}
@props(['question', 'text', 'yes', 'run'])

<span
    class="contents"
    x-data
    x-on:click="$dispatch('ask-first', {
        question: {{ Js::from($question) }},
        text: {{ Js::from($text) }},
        yes: {{ Js::from($yes) }},
        run: () => $wire.{{ $run }},
    })"
>{{ $slot }}</span>
