<?php

namespace App\Livewire;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The bell in the top bar: how many notifications are unread, and the newest ones.
 */
class NotificationBell extends Component
{
    private const SHOWN = 4;

    #[Computed]
    public function unread(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    #[Computed]
    public function newest(): Collection
    {
        return Auth::user()->notifications()->limit(self::SHOWN)->get();
    }

    /**
     * Mark one as read, and show it on the notifications page.
     */
    public function open(string $id): void
    {
        Auth::user()->notifications()->findOrFail($id)->markAsRead();

        $this->dispatch('notifications-changed');
        $this->redirect(route('notifications.index').'#notification-'.$id);
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        $this->dispatch('notifications-changed');
    }

    /**
     * Runs every 30 seconds, and when the notifications page changes something. The bell draws itself again.
     */
    #[On('notifications-changed')]
    public function refreshBell(): void {}
}
