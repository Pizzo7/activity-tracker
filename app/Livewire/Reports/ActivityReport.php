<?php

namespace App\Livewire\Reports;

use App\Concerns\ChecksDates;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

    private const ROWS_PER_PAGE = 25;

    // The filters. They are kept in the page address, so a report can be shared as a link.
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $activity = '';

    #[Url]
    public string $person = '';

    #[Url]
    public string $status = '';

    /**
     * Runs once, when the page is first opened. Starts with the last 7 days.
     */
    public function mount(): void
    {
        if ($this->from === '' && $this->to === '') {
            $this->choosePeriod('Last 7 days');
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
     * The quick periods, each with its first and last day.
     *
     * @return array<string, array{from: string, to: string}>
     */
    #[Computed]
    public function periods(): array
    {
        $today = CarbonImmutable::today();

        $firstDays = [
            'Today' => $today,
            'Last 7 days' => $today->subDays(6),
            'Last 30 days' => $today->subDays(29),
            'This month' => $today->startOfMonth(),
        ];

        return array_map(
            fn (CarbonImmutable $firstDay): array => ['from' => $firstDay->toDateString(), 'to' => $today->toDateString()],
            $firstDays,
        );
    }

    /**
     * Runs when a quick period is clicked.
     */
    public function choosePeriod(string $name): void
    {
        $this->fill($this->periods()[$name] ?? []);
        $this->resetPage();
    }

    /**
     * Empty the search and show everyone, every activity and every status again. The dates stay the same.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'activity', 'person', 'status');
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
     * Today is left out, because it is not over. When the report is about certain updates
     * (a search, one person or one status), this list is empty.
     *
     * @return list<array{title: string, days: list<string>}>
     */
    #[Computed]
    public function missed(): array
    {
        if ($this->search || $this->person || $this->status) {
            return [];
        }

        $lastDay = min($this->to, CarbonImmutable::yesterday()->toDateString());

        $updatedDays = ActivityUpdate::query()
            ->betweenDates($this->from, $this->to)
            ->get(['activity_id', 'work_date'])
            ->groupBy('activity_id')
            ->map(fn (Collection $updates): array => $updates->map(fn (ActivityUpdate $update): string => $update->work_date->toDateString())->all());

        $activities = Activity::query()
            ->when($this->activity, fn (Builder $query, string $id) => $query->where('id', (int) $id))
            ->orderBy('title')
            ->get();

        $missed = [];

        foreach ($activities as $activity) {
            $days = array_diff($activity->daysOnList($this->from, $lastDay), $updatedDays->get($activity->id, []));

            if ($days !== []) {
                $missed[] = ['title' => $activity->title, 'days' => array_values($days)];
            }
        }

        return $missed;
    }

    /**
     * The choices in the "Activity" box. Switched-off ones are included, because they have history.
     *
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function activities(): Collection
    {
        return Activity::orderBy('title')->get(['id', 'title']);
    }

    /**
     * The choices in the "Person" box.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function people(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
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
        Flux::toast(variant: 'success', heading: 'Report ready', text: number_format($count).' '.Str::plural('update', $count).' in your download. It opens in Excel.');

        return response()->streamDownload(function () {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            // These three bytes tell Excel the file is UTF-8, so names with accents look right.
            fwrite($file, "\xEF\xBB\xBF");

            $this->writeRow($file, ['Day', 'Updated at', 'Activity', 'Status', 'Remark', 'Name', 'Staff ID', 'Job title', 'Phone']);

            // lazy() reads a few hundred rows at a time, so a big report does not fill the memory.
            foreach ($this->results()->with(['activity', 'user.jobTitle'])->orderBy('work_date')->orderBy('id')->lazy(500) as $update) {
                $this->writeRow($file, [
                    $update->work_date->toDateString(),
                    $update->created_at?->format('Y-m-d H:i') ?? '',
                    $update->activity->title,
                    $update->status->label(),
                    $update->remark ?? '',
                    $update->user->name,
                    $update->user->staff_id ?? '',
                    $update->user->jobTitle->name ?? '',
                    $update->user->phone ?? '',
                ]);
            }

            fclose($file);
        }, "activity-report-{$this->from}-to-{$this->to}.csv", ['Content-Type' => 'text/csv']);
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
            ->betweenDates($this->from, $this->to)
            // when() adds a rule only if that filter was chosen.
            ->when(trim($this->search), fn (Builder $query, string $words) => $query->where(fn (Builder $query) => $query
                ->whereLike('remark', "%{$words}%")
                ->orWhereRelation('activity', 'title', 'like', "%{$words}%")
                ->orWhereRelation('user', 'name', 'like', "%{$words}%")
                ->orWhereRelation('user', 'staff_id', 'like', "%{$words}%")))
            ->when($this->activity, fn (Builder $query, string $id) => $query->where('activity_id', (int) $id))
            ->when($this->person, fn (Builder $query, string $id) => $query->where('user_id', (int) $id))
            ->when(ActivityStatus::tryFrom($this->status), fn (Builder $query, ActivityStatus $status) => $query->where('status', $status));
    }

    /**
     * Write one line of the CSV file.
     *
     * Excel runs any cell that starts with = + - or @ as a formula. Someone could hide
     * a harmful formula in a remark, so we put a ' in front to make it plain text.
     *
     * @param  resource  $file
     * @param  list<string>  $cells
     */
    private function writeRow($file, array $cells): void
    {
        $safeCells = array_map(
            fn (string $cell): string => preg_match('/^[=+\-@\t\r]/', $cell) === 1 ? "'".$cell : $cell,
            $cells,
        );

        fputcsv($file, $safeCells, escape: '');
    }
}
