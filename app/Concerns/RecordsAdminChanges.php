<?php

namespace App\Concerns;

use App\Models\LogEntry;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

/**
 * For the admin pages: writes down who changed what, and shows the latest changes.
 */
trait RecordsAdminChanges
{
    /**
     * Which page this is: 'activities', 'staff' or 'job titles'.
     */
    abstract protected function area(): string;

    /**
     * The latest changes on this page, newest first.
     *
     * @return Collection<int, LogEntry>
     */
    #[Computed]
    public function recentChanges(): Collection
    {
        return LogEntry::where('area', $this->area())->with('user')->latest('id')->limit(5)->get();
    }

    protected function recordChange(string $description): void
    {
        LogEntry::record($this->area(), $description);
    }
}
