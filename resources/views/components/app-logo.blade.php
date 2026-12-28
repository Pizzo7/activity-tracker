@props([
    'sidebar' => false,
])

{{-- The full name is too long for the menu, so the menu shows the short one. --}}
@if ($sidebar)
    <flux:sidebar.brand name="Activity Tracker" {{ $attributes }}>
        <x-slot name="logo" class="flex size-8 items-center justify-center text-white">
            <x-app-logo-icon class="size-6" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="config('app.name')" {{ $attributes }}>
        <x-slot name="logo" class="flex size-8 items-center justify-center text-done">
            <x-app-logo-icon class="size-6" />
        </x-slot>
    </flux:brand>
@endif
