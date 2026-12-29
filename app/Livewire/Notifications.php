<?php

namespace App\Livewire;

use App\Concerns\ShowsSuccess;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * All notifications of the person who is logged in. Everyone sees and changes only their own.
 */
#[Title('Notifications')]
class Notifications extends Component
{
    use ShowsSuccess;
    use WithPagination;

    private const ROWS_PER_PAGE = 20;

    #[Url]
    public bool $onlyUnread = false;

    /**
     * One page of notifications, newest first.
     *
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    #[Computed]
    public function notifications(): LengthAwarePaginator
    {
        return Auth::user()->notifications()
            ->when($this->onlyUnread, fn ($query) => $query->whereNull('read_at'))
            ->paginate(self::ROWS_PER_PAGE);
    }

    #[Computed]
    public function unread(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    /**
     * Switch between all notifications and only the unread ones.
     */
    public function show(bool $onlyUnread): void
    {
        $this->onlyUnread = $onlyUnread;
        $this->resetPage();
    }

    /**
     * Mark one as read, or as unread again to come back to it later.
     */
    public function toggleRead(string $id): void
    {
        $notification = $this->find($id);
        $notification->read_at === null ? $notification->markAsRead() : $notification->markAsUnread();

        $this->dispatch('notifications-changed');
    }

    /**
     * Mark every one as read. They stay in the list.
     */
    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        $this->dispatch('notifications-changed');
        $this->showSuccess('All marked as read', 'You have no unread notifications.');
    }

    /**
     * Delete one. The update it was about is not touched.
     */
    public function delete(string $id): void
    {
        $this->find($id)->delete();

        $this->dispatch('notifications-changed');
        $this->showSuccess('Notification deleted', 'The update itself stays in the reports.');
    }

    /**
     * Delete all of them.
     */
    public function clear(): void
    {
        Auth::user()->notifications()->delete();
        $this->resetPage();

        $this->dispatch('notifications-changed');
        $this->showSuccess('Notifications cleared', 'The updates themselves stay in the reports.');
    }

    /**
     * Runs when the bell changes something. The page draws itself again.
     */
    #[On('notifications-changed')]
    public function refreshNotifications(): void {}

    /**
     * Only among the person's own notifications, so nobody can touch those of someone else.
     */
    private function find(string $id): DatabaseNotification
    {
        return Auth::user()->notifications()->findOrFail($id);
    }
}
