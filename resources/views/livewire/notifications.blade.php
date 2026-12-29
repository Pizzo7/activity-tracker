<section class="mx-auto w-full max-w-6xl">
    <x-page-header title="Notifications" description="News from your colleagues about the daily work. They disappear after {{ \App\Actions\TellTheTeam::DAYS_KEPT }} days." />

    <x-panel class="mt-6">
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
            <div class="choices" role="group" aria-label="Which notifications to show">
                <button type="button" wire:click="show(false)" aria-pressed="{{ $onlyUnread ? 'false' : 'true' }}" class="choice-button">All</button>
                <button type="button" wire:click="show(true)" aria-pressed="{{ $onlyUnread ? 'true' : 'false' }}" class="choice-button">Unread ({{ $this->unread }})</button>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button size="sm" icon="check" wire:click="markAllAsRead" :disabled="$this->unread === 0">Mark all as read</flux:button>
                @if ($this->notifications->total() > 0)
                    <x-ask-first
                        question="Delete all your notifications?"
                        text="You cannot undo this. The updates themselves stay in the reports."
                        yes="Yes, delete all"
                        run="clear()"
                    >
                        <flux:button size="sm" variant="ghost" icon="trash">Clear all</flux:button>
                    </x-ask-first>
                @endif
            </div>
        </div>

        <ul class="mt-4 divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @forelse ($this->notifications as $notification)
                <li id="notification-{{ $notification->id }}" wire:key="notification-{{ $notification->id }}" class="points-out flex flex-wrap items-center justify-between gap-x-8 gap-y-3 py-4">
                    <div class="min-w-0 flex-1 basis-72"><x-notification-text :$notification /></div>

                    <div class="flex flex-wrap gap-1 max-sm:ps-5">
                        {{-- Opens the daily board at this activity. A full page load, so the browser can point it out. --}}
                        <x-icon-button icon="arrow-top-right-on-square" name="Open on the daily board" :href="route('board', array_filter(['date' => $notification->data['date']])).'#activity-'.$notification->data['activity_id']" />
                        <x-icon-button :icon="$notification->read_at === null ? 'envelope-open' : 'envelope'" :name="$notification->read_at === null ? 'Mark as read' : 'Mark as unread'" wire:click="toggleRead('{{ $notification->id }}')" />
                        <x-icon-button icon="trash" name="Delete" wire:click="delete('{{ $notification->id }}')" />
                    </div>
                </li>
            @empty
                <li class="py-12 text-center text-sm text-zinc-600 dark:text-zinc-300">{{ $onlyUnread ? 'You have read everything.' : 'No notifications yet. You get one when a colleague leaves work pending, finishes it, or adds an activity.' }}</li>
            @endforelse
        </ul>

        @if ($this->notifications->hasPages())
            <flux:pagination :paginator="$this->notifications" />
        @endif
    </x-panel>
</section>
