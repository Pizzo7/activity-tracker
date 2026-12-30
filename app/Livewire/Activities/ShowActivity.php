<?php

namespace App\Livewire\Activities;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The details of one activity: what to do, who does it, how it stands today, and its whole history.
 * The tables on the other pages show only a summary and lead here.
 */
class ShowActivity extends Component
{
    use WithPagination;

    private const ROWS_PER_PAGE = 10;

    #[Locked]
    public int $activityId;

    // Where the back arrow leads: the list the person came from, with its search and filters.
    #[Locked]
    public string $backTo = '';

    /**
     * Runs once, when the page is first opened. A link such as /activities/5?update=80
     * opens the page of the history that holds update 80.
     */
    public function mount(int $activity): void
    {
        $this->activityId = $activity;
        $this->backTo = $this->pageBefore();

        $update = $this->activity()->updates()->find(request()->integer('update'));

        if ($update !== null) {
            $this->setPage($this->pageOf($update));
        }
    }

    public function render(): View
    {
        return view('livewire.activities.show-activity')->title($this->activity()->title);
    }

    /**
     * The activity itself. Someone who may not see it gets "not found".
     */
    #[Computed]
    public function activity(): Activity
    {
        return Activity::query()
            ->visibleTo(Auth::user())
            ->with(['creator', 'jobTitle'])
            ->findOrFail($this->activityId);
    }

    /**
     * The status today, or null when the activity is not on today's board.
     */
    #[Computed]
    public function statusToday(): ?ActivityStatus
    {
        $today = today()->toDateString();
        $activity = Activity::query()->forDay($today)->withUpdatesOn($today)->find($this->activityId);

        if ($activity === null) {
            return null;
        }

        return $activity->endedDone() ? ActivityStatus::Done : ActivityStatus::Pending;
    }

    /**
     * The numbers above the history.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function totals(): array
    {
        $updates = $this->activity()->updates();

        return [
            'Updates' => $updates->count(),
            'Marked done' => $updates->clone()->where('status', ActivityStatus::Done)->count(),
            'Marked pending' => $updates->clone()->where('status', ActivityStatus::Pending)->count(),
            'People' => $updates->clone()->distinct()->count('user_id'),
        ];
    }

    /**
     * One page of the history, newest first, with the details of each person.
     *
     * @return LengthAwarePaginator<int, ActivityUpdate>
     */
    #[Computed]
    public function updates(): LengthAwarePaginator
    {
        return $this->activity()->updates()
            ->with('user.jobTitle')
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->paginate(self::ROWS_PER_PAGE);
    }

    /**
     * The page of this app that was open before this one. Without one (a shared link, for example), the daily board.
     */
    private function pageBefore(): string
    {
        $previous = url()->previous();
        $isInTheApp = Str::startsWith($previous, url('/').'/');
        $isThisPage = Str::before($previous, '?') === url()->current();

        return $isInTheApp && ! $isThisPage ? $previous : route('board');
    }

    /**
     * On which page of the history is this update? Count the ones that stand above it.
     */
    private function pageOf(ActivityUpdate $update): int
    {
        $day = $update->work_date->toDateString();

        $newerDays = $this->activity()->updates()->whereDate('work_date', '>', $day)->count();
        $laterThatDay = $this->activity()->updates()->onDate($day)->where('id', '>', $update->id)->count();

        return intdiv($newerDays + $laterThatDay, self::ROWS_PER_PAGE) + 1;
    }
}
