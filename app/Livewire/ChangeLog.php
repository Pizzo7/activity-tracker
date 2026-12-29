<?php

namespace App\Livewire;

use App\Concerns\ChecksDates;
use App\Models\AdminChange;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Everything that admins changed in the whole app: activities, people and job titles.
 * The work itself (who marked what as done) is on the reports page.
 */
#[Title('Change log')]
class ChangeLog extends Component
{
    use ChecksDates;
    use WithPagination;

    private const ROWS_PER_PAGE = 25;

    // The search and the filters. They are kept in the page address.
    #[Url]
    public string $search = '';

    #[Url]
    public string $area = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /**
     * Runs before every action on this page. Anyone who is not an admin is stopped here.
     */
    public function boot(): void
    {
        $this->authorize('see-change-log');
    }

    /**
     * Runs when any filter changes: go back to the first page.
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * Show every change again.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'area', 'from', 'to');
        $this->resetPage();
    }

    /**
     * One page of the changes that match, newest first. An empty date means no limit on that side.
     *
     * @return LengthAwarePaginator<int, AdminChange>
     */
    #[Computed]
    public function changes(): LengthAwarePaginator
    {
        return AdminChange::query()
            ->with('user')
            // when() adds a rule only if that filter was used.
            ->when(trim($this->search), fn (Builder $query, string $words) => $query->where(fn (Builder $query) => $query
                ->whereLike('description', "%{$words}%")
                ->orWhereRelation('user', 'name', 'like', "%{$words}%")))
            ->when($this->area, fn (Builder $query, string $area) => $query->where('area', $area))
            ->when($this->isRealDate($this->from), fn (Builder $query) => $query->whereDate('created_at', '>=', $this->from))
            ->when($this->isRealDate($this->to), fn (Builder $query) => $query->whereDate('created_at', '<=', $this->to))
            ->orderByDesc('id')
            ->paginate(self::ROWS_PER_PAGE);
    }
}
