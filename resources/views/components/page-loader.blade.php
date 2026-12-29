{{--
    Blurs the page while a slow request is running, with a small box in the middle. It is hidden until
    resources/js/page-loader.js shows it. The animation is in resources/css/loader.css.
--}}
<div class="page-loader" role="status" data-page-loader hidden>
    <div class="page-loader-box">
        <svg class="page-loader-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 96" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            {{-- The board --}}
            <path stroke-width="8" d="M44 92H12a8 8 0 0 1-8-8V22a8 8 0 0 1 8-8h64a8 8 0 0 1 8 8v18" />
            <rect fill="currentColor" stroke="none" x="23" y="6" width="42" height="19" rx="4" />

            {{-- The ticks, which draw themselves one after the other --}}
            <path class="page-loader-tick" pathLength="1" stroke-width="5" d="m21 44 6 6 11-12" />
            <path class="page-loader-tick" pathLength="1" stroke-width="5" d="m21 66 6 6 11-12" />

            {{-- The clock, with a hand that goes round --}}
            <circle fill="currentColor" stroke="none" cx="76" cy="72" r="24" />
            <path class="page-loader-hand" stroke="#ffffff" stroke-width="5" d="M76 72V59" />
            <path stroke="#ffffff" stroke-width="5" d="m76 72 8 5" />
        </svg>

        {{-- Only screen readers read this out --}}
        <p class="page-loader-text" data-page-loader-text>Loading</p>
    </div>
</div>
