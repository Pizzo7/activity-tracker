/*
 * Shows the full-page loader when a request takes a while.
 * Quick requests finish before the wait is over, so they never cause a flash.
 */
const WAIT_BEFORE_SHOWING = 250; // milliseconds

let timer;

function showLoader(text) {
    clearTimeout(timer);

    timer = setTimeout(() => {
        const loader = document.querySelector('[data-page-loader]');

        loader.hidden = false;
        loader.querySelector('[data-page-loader-text]').textContent = text;
    }, WAIT_BEFORE_SHOWING);
}

function hideLoader() {
    clearTimeout(timer);

    // Error pages have no loader.
    document.querySelector('[data-page-loader]')?.setAttribute('hidden', '');
}

// Normal forms, such as signing in and out. Livewire forms cancel the event, so they are skipped.
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented) {
        showLoader(event.target.dataset.loadingText ?? 'Loading');
    }
});

// Moving from one page to another.
document.addEventListener('livewire:navigate', () => showLoader('Opening the page'));
document.addEventListener('livewire:navigated', hideLoader);

// Coming back with the browser's Back button.
window.addEventListener('pageshow', hideLoader);

// When the session has ended, go straight to the sign-in page instead of asking first.
// After signing in, the person is back on this page.
document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (response.status === 419) {
                preventDefault();
                window.location.reload();
            }
        });
    });
});
