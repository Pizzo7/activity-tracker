<?php

namespace App\Livewire\Reports;

use App\Actions\WriteActivityCsv;
use App\Concerns\ChecksDates;
use App\Concerns\ShowsSuccess;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\JobTitle;
use App\Models\LogEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The report page: search the history of updates between any two dates,
 * narrow it down, and download the result for Excel.
 */
#[Title('Reports')]
class ActivityReport extends Component
{
    use ChecksDates, WithPagination;
    use ShowsSuccess;

    private const ROWS_PER_PAGE = 25;

    // The filters. They are kept in the page address, so a report can be shared as a link.
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $search = '';

    // The category of the activity: the number of a job title, or "everyone".
    #[Url]
    public string $jobTitle = '';

    #[Url]
    public string $status = '';

    /**
     * Runs once, when the page is first opened. Starts with the last 7 days.
     */
    public function mount(): void
    {
        if ($this->from === '' && $this->to === '') {
            $this->to = CarbonImmutable::today()->toDateString();
            $this->from = CarbonImmutable::today()->subDays(6)->toDateString();
        }
    }

    /**
     * Runs when any filter changes: go back to the first page of results.
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * The job titles to choose from. Support staff have only their own, because they see no other work.
     *
     * @return EloquentCollection<int, JobTitle>
     */
    #[Computed]
    public function jobTitles(): EloquentCollection
    {
        $user = Auth::user();

        return JobTitle::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->whereKey($user->job_title_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * Empty the search and show every job title and status again. The dates stay the same.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'jobTitle', 'status');
        $this->resetPage();
    }

    /**
     * What is wrong with the chosen dates, or null when they are fine.
     */
    #[Computed]
    public function dateProblem(): ?string
    {
        if (! $this->isRealDate($this->from) || ! $this->isRealDate($this->to)) {
            return 'Choose a start date and an end date.';
        }

        if ($this->from > $this->to) {
            return 'The start date must be before the end date.';
        }

        return null;
    }

    /**
     * One page of results, newest first.
     *
     * @return LengthAwarePaginator<int, ActivityUpdate>
     */
    #[Computed]
    public function updates(): LengthAwarePaginator
    {
        return $this->results()
            ->with(['activity', 'user'])
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->paginate(self::ROWS_PER_PAGE);
    }

    /**
     * The totals above the table. They count every result, not only the page on screen.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function totals(): array
    {
        return [
            'updates' => $this->results()->count(),
            'marked done' => $this->results()->where('status', ActivityStatus::Done)->count(),
            'marked pending' => $this->results()->where('status', ActivityStatus::Pending)->count(),
            'people' => $this->results()->distinct()->count('user_id'),
        ];
    }

    /**
     * The days when an activity was on the list but nobody updated it, newest day first.
     * Today is left out, because it is not over. A search looks only at the title here, because there is no remark
     * or person to search. A report about one status is about updates, so then this list is empty.
     *
     * @return list<array{id: int, title: string, days: list<string>}>
     */
    #[Computed]
    public function missed(): array
    {
        if ($this->status) {
            return [];
        }

        $lastDay = min($this->to, CarbonImmutable::yesterday()->toDateString());

        $updatedDays = $this->updatedDays();

        $activities = Activity::query()
            ->visibleTo(Auth::user())
            ->when($this->jobTitle, fn (Builder $query, string $choice) => $query->ofJobTitle($choice))
            ->when(trim($this->search), fn (Builder $query, string $words) => $query->whereLike('title', "%{$words}%"))
            ->orderBy('title')
            ->get();

        $missed = [];

        foreach ($activities as $activity) {
            $days = array_diff($activity->daysOnList($this->from, $lastDay), $updatedDays[$activity->id] ?? []);

            if ($days !== []) {
                $missed[] = ['id' => $activity->id, 'title' => $activity->title, 'days' => array_values($days)];
            }
        }

        return $missed;
    }

    /**
     * The days on which each activity was updated, with the number of the activity as the key.
     *
     * @return array<int, list<string>>
     */
    private function updatedDays(): array
    {
        $days = [];

        $updates = ActivityUpdate::query()
            ->betweenDates($this->from, $this->to)
            ->get(['activity_id', 'work_date']);

        foreach ($updates as $update) {
            $days[$update->activity_id][] = $update->work_date->toDateString();
        }

        return $days;
    }

    /**
     * Download all the results as a CSV file, which opens in Excel.
     */
    public function export(): ?StreamedResponse
    {
        if ($this->dateProblem() !== null) {
            return null;
        }

        $count = $this->totals()['updates'];
        $updates = number_format($count).' '.Str::plural('update', $count);
        LogEntry::record('accounts', "Downloaded the report from {$this->from} to {$this->to} ({$updates})");
        $this->showSuccess('Report ready', "{$updates} in your download. It opens in Excel.");

        return response()->streamDownload(
            fn () => app(WriteActivityCsv::class)->handle($this->results()),
            "activity-report-{$this->from}-to-{$this->to}.csv",
            ['Content-Type' => 'text/csv'],
        );
    }

    /**
     * The search itself. The table, the totals and the download all use it,
     * so they can never disagree with each other.
     *
     * @return Builder<ActivityUpdate>
     */
    private function results(): Builder
    {
        return ActivityUpdate::query()
            ->visibleTo(Auth::user())
            ->betweenDates($this->from, $this->to)
            // when() adds a rule only if that filter was chosen.
            ->when(trim($this->search), $this->contains(...))
            ->when(
                $this->jobTitle,
                fn (Builder $query, string $choice) => $query
                    ->whereRelation('activity', fn (Builder $activity) => $activity->ofJobTitle($choice)),
            )
            ->when(
                ActivityStatus::tryFrom($this->status),
                fn (Builder $query, ActivityStatus $status) => $query->where('status', $status),
            );
    }

    /**
     * Only the updates with these words in the remark, the activity, or the name or staff ID of the person.
     *
     * @param  Builder<ActivityUpdate>  $query
     */
    private function contains(Builder $query, string $words): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereLike('remark', "%{$words}%")
            ->orWhereRelation('activity', 'title', 'like', "%{$words}%")
            ->orWhereRelation('user', 'name', 'like', "%{$words}%")
            ->orWhereRelation('user', 'staff_id', 'like', "%{$words}%"));
    }
}
