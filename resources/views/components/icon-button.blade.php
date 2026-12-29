{{-- A button that shows only an icon. Its name appears when you point at it, and screen readers read "name + of". --}}
@props(['icon', 'name', 'of' => ''])

<flux:button size="sm" variant="ghost" square :icon="$icon" icon:variant="outline" :tooltip="$name" :aria-label="trim($name.' '.$of)" {{ $attributes }} />
