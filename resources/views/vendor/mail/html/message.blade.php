{{-- The frame of every email: the picture, the text, and a small line at the bottom. --}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')" />
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
{{ config('app.name') }} sent this email automatically. Please do not reply to it.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
