@php
    $themes = [
        ['value' => 'light', 'label' => 'Light', 'note' => 'Best in a bright room'],
        ['value' => 'dark', 'label' => 'Dark', 'note' => 'Easier on the eyes at night'],
        ['value' => 'system', 'label' => 'System', 'note' => 'Follows your computer'],
    ];
@endphp

<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Appearance" description="How the app looks for you." />

    <div class="mt-6 grid gap-6">
        <x-settings.section title="Theme" description="The change is instant and applies to this browser only.">
            <div x-data class="grid gap-4 sm:grid-cols-3" role="radiogroup" aria-label="Theme">
                @foreach ($themes as $theme)
                    <label class="theme-card">
                        <input type="radio" name="theme" value="{{ $theme['value'] }}" x-model="$flux.appearance" class="sr-only" />

                        <span class="relative block" aria-hidden="true">
                            <x-settings.theme-preview :theme="$theme['value']" />
                            @if ($theme['value'] === 'system')
                                <x-settings.theme-preview theme="dark" class="theme-preview-half" />
                            @endif
                        </span>

                        <span class="mt-3 flex items-start justify-between gap-2">
                            <span>
                                <span class="block font-semibold text-zinc-900 dark:text-white">{{ $theme['label'] }}</span>
                                <span class="block text-sm text-zinc-600 dark:text-zinc-300">{{ $theme['note'] }}</span>
                            </span>
                            <flux:icon.check-circle variant="solid" class="theme-card-check size-5.5 shrink-0 text-done" />
                        </span>
                    </label>
                @endforeach
            </div>
        </x-settings.section>
    </div>
</section>
