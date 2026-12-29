{{-- The app's symbol: a checklist with a clock, because the app tracks daily tasks and when they were done. --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 96" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    {{-- The board, left open at the corner where the clock sits --}}
    <path stroke-width="8" d="M44 92H12a8 8 0 0 1-8-8V22a8 8 0 0 1 8-8h64a8 8 0 0 1 8 8v18" />
    <path fill="currentColor" stroke="none" d="M26 9h9a9.500 9.500 0 0 1 18 0h9a3 3 0 0 1 3 3v9a4 4 0 0 1-4 4H27a4 4 0 0 1-4-4v-9a3 3 0 0 1 3-3Zm18-2.500a3.500 3.500 0 1 0 0 7 3.500 3.500 0 0 0 0-7Z" fill-rule="evenodd" />
    <path stroke-width="5" d="m21 44 6 6 11-12M21 66l6 6 11-12M46 41h18" />
    {{-- The clock, with its hands cut out --}}
    <path fill="currentColor" stroke="none" fill-rule="evenodd" d="M76 48a24 24 0 1 1 0 48 24 24 0 0 1 0-48Zm-2 9a2.500 2.500 0 0 0-2.500 2.500V73c0 .9.500 1.700 1.200 2.100l9 5.500a2.500 2.500 0 0 0 2.600-4.200l-7.800-4.800V59.500A2.500 2.500 0 0 0 74 57Z" />
</svg>
