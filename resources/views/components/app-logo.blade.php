{{-- The app's name at the top of the menu. The full name is too long to fit on one line, so it is split in two. --}}
<a {{ $attributes->class('sidebar-brand') }}>
    <span class="sidebar-brand-tile">
        <x-app-logo-icon class="size-5.5" />
    </span>
    <span>
        <span class="block font-bold">Activity Tracker</span>
        <span class="block text-xs text-white/75">Applications Support</span>
    </span>
</a>
