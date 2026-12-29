<?php

namespace App\Livewire;

use App\Concerns\ChecksDates;
use App\Models\ActivityUpdate;
use App\Models\LogEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use stdClass;

/**
 * Everything that everyone did, in one list: the updates of the daily work, the changes by admins,
 * and the sign-ins and account changes. For admins only.
 */
#[Title('Logs')]
class Logs extends Component
{
    use ChecksDates;
    use WithPagination;

    private const ROWS_PER_PAGE = 25;

    // The search and the filters. They are kept in the page address.
    #[Url]
    public string $search = '';

    #[Url]
    public string $person = '';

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
        $this->authorize('see-logs');
    }

    /**
     * Runs when any filter changes: go back to the first page.
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * Show everything again.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'person', 'area', 'from', 'to');
        $this->resetPage();
    }

    /**
     * The people to choose from.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function people(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    /**
     * One page of the lines that match, newest first. An empty date means no limit on that side.
     *
     * @return LengthAwarePaginator<int, stdClass>
     */
    #[Computed]
    public function lines(): LengthAwarePaginator
    {
        return DB::query()
            ->fromSub($this->work()->unionAll($this->entries()), 'log')
            ->join('users', 'users.id', '=', 'log.user_id')
            ->select('log.*', 'users.name', 'users.staff_id')
            // when() adds a rule only if that filter was used.
            ->when(
                trim($this->search),
                fn (Builder $query, string $words) => $query->whereAny(['text', 'remark', 'name'], 'like', "%{$words}%"),
            )
            ->when($this->person, fn (Builder $query, string $id) => $query->where('user_id', (int) $id))
            ->when($this->area, fn (Builder $query, string $area) => $query->where('area', $area))
            ->when(
                $this->isRealDate($this->from),
                fn (Builder $query) => $query->where('log.created_at', '>=', CarbonImmutable::parse($this->from)),
            )
            ->when(
                $this->isRealDate($this->to),
                fn (Builder $query) => $query->where('log.created_at', '<', CarbonImmutable::parse($this->to)->addDay()),
            )
            ->orderByDesc('log.created_at')
            ->orderByDesc('log.id')
            ->paginate(self::ROWS_PER_PAGE);
    }

    /**
     * The updates of the daily work. They have the same columns as entries(), so the database can put both in one list.
     */
    private function work(): Builder
    {
        return ActivityUpdate::query()
            ->join('activities', 'activities.id', '=', 'activity_updates.activity_id')
            ->select('activity_updates.id', 'activity_updates.user_id', 'activity_updates.created_at')
            ->selectRaw("'work' as area")
            ->addSelect('activities.title as text', 'activity_updates.remark', 'activity_updates.status', 'activity_updates.activity_id')
            ->toBase();
    }

    /**
     * Everything else: the changes by admins, the sign-ins and the account changes.
     */
    private function entries(): Builder
    {
        return LogEntry::query()
            ->select('id', 'user_id', 'created_at', 'area', 'description as text')
            ->selectRaw('null as remark, null as status, null as activity_id')
            ->toBase();
    }
}
