{{-- A tiny drawing of the app in light or dark colours. Its style is in resources/css/settings.css. --}}
@props(['theme'])

<span {{ $attributes->class(['theme-preview', 'theme-preview-dark' => $theme === 'dark']) }}>
    <span class="theme-preview-menu"></span>
    <span class="theme-preview-page">
        <span class="theme-preview-title"></span>
        <span class="theme-preview-cards"><span></span><span></span><span></span></span>
        <span class="theme-preview-list"></span>
    </span>
</span>
