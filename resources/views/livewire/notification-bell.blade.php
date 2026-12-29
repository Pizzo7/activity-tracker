<div wire:poll.30s="refreshBell">
    <flux:dropdown position="bottom" align="end">
        <button type="button" class="top-bar-button relative size-10 justify-center" aria-label="Notifications: {{ $this->unread }} unread" data-test="bell">
            <flux:icon.bell class="size-5.5" />
            @if ($this->unread > 0)
                <span class="bell-count" aria-hidden="true">{{ $this->unread > 99 ? '99+' : $this->unread }}</span>
            @endif
        </button>

        <flux:menu class="w-88 max-w-[calc(100vw-2rem)]">
            <div class="flex items-center justify-between gap-4 px-2 py-1.5">
                <p class="font-semibold text-zinc-900 dark:text-white">Notifications</p>
                @if ($this->unread > 0)
                    <button type="button" wire:click="markAllAsRead" class="bell-link">Mark all as read</button>
                @endif
            </div>
            <flux:menu.separator />

            @forelse ($this->newest as $notification)
                <flux:menu.item as="button" wire:click="open('{{ $notification->id }}')" wire:key="bell-{{ $notification->id }}" class="items-start! whitespace-normal py-2.5!">
                    <x-notification-text :$notification short />
                </flux:menu.item>
            @empty
                <p class="px-2 py-5 text-center text-sm text-zinc-600 dark:text-zinc-300">Nothing new.</p>
            @endforelse

            <flux:menu.separator />
            <flux:menu.item :href="route('notifications.index')" wire:navigate class="justify-center">See all notifications</flux:menu.item>
        </flux:menu>
    </flux:dropdown>
</div>
