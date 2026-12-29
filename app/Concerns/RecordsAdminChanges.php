<?php

namespace App\Concerns;

use App\Models\AdminChange;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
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
     * @return Collection<int, AdminChange>
     */
    #[Computed]
    public function recentChanges(): Collection
    {
        return AdminChange::where('area', $this->area())->with('user')->latest('id')->limit(5)->get();
    }

    protected function recordChange(string $description): void
    {
        AdminChange::create(['user_id' => Auth::id(), 'area' => $this->area(), 'description' => $description]);
    }
}
