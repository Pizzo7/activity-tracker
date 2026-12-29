<?php

namespace App\Livewire;

use App\Models\Activity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The bell in the top bar. It lists the activities that are still pending today.
 */
class PendingBell extends Component
{
    /**
     * Other parts of the app send "activities-changed" when something may have changed.
     * The bell then counts again.
     */
    #[On('activities-changed')]
    public function render(): View
    {
        $today = today()->toDateString();

        $pending = Activity::query()
            ->forDay($today)
            ->with(['latestUpdate.user', 'updates' => fn (HasMany $updates) => $updates->onDate($today)->orderBy('id')])
            ->orderBy('title')
            ->get()
            ->reject(fn (Activity $activity): bool => $activity->endedDone());

        return view('livewire.pending-bell', ['pending' => $pending]);
    }
}
