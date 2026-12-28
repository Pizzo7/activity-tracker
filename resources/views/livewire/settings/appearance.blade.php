<x-settings.layout heading="Appearance" subheading="Choose light or dark, or follow your computer's setting.">
    <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" aria-label="Appearance">
        <flux:radio value="light" icon="sun">Light</flux:radio>
        <flux:radio value="dark" icon="moon">Dark</flux:radio>
        <flux:radio value="system" icon="computer-desktop">System</flux:radio>
    </flux:radio.group>
</x-settings.layout>
