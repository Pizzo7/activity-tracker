{{-- The app's name at the top of the menu, with the type of user who is logged in. --}}
<a {{ $attributes->class('sidebar-brand') }}>
    <span class="sidebar-brand-tile">
        <x-app-logo-icon class="size-5.5" />
    </span>
    <span class="sidebar-brand-text">
        <span class="block font-bold">Activity Tracker</span>
        <span class="block text-xs text-white/75">{{ \App\Models\User::ROLES[auth()->user()->role] }}</span>
    </span>
</a>
