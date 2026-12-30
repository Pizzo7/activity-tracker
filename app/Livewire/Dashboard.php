<?php

namespace App\Livewire;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The dashboard: how the team is doing today, what needs attention, and how the last week went.
 * It is only for reading. The work itself is done on the daily board.
 */
#[Title('Dashboard')]
class Dashboard extends Component
{
    // How many days the "Last 7 days" part shows, today included.
    private const DAYS_SHOWN = 7;

    // How many pending activities "Needs attention" shows. The daily board shows them all.
    public const PENDING_SHOWN = 5;

    /**
     * Today's activities, each with today's updates.
     *
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function activities(): Collection
    {
        return $this->activitiesOf(today());
    }

    /**
     * What is still pending today. Work left from earlier days comes first, because it is already late.
     *
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function pending(): Collection
    {
        return $this->activities()
            ->reject(fn (Activity $activity): bool => $activity->endedDone())
            ->sortByDesc(fn (Activity $activity): bool => $this->leftPending()->has($activity->id))
            ->values();
    }

    /**
     * How each activity was left before today, with who updated it last.
     *
     * @return Collection<int, ActivityUpdate>
     */
    #[Computed]
    public function previousUpdates(): Collection
    {
        return ActivityUpdate::query()->lastBefore(today()->toDateString())->with('user')->get()->keyBy('activity_id');
    }

    /**
     * The work that was already pending before today, with who left it and why.
     *
     * @return Collection<int, ActivityUpdate>
     */
    #[Computed]
    public function leftPending(): Collection
    {
        return $this->previousUpdates()->where('status', ActivityStatus::Pending);
    }

    /**
     * How many people can log in, and how many of the team made an update today.
     *
     * @return array{total: int, withUpdates: int}
     */
    #[Computed]
    public function staff(): array
    {
        return [
            'total' => User::where('is_active', true)->count(),
            'withUpdates' => ActivityUpdate::visibleTo(Auth::user())
                ->onDate(today()->toDateString())
                ->distinct()
                ->count('user_id'),
        ];
    }

    /**
     * How much was done on each of the last days, today first.
     *
     * @return list<array{day: CarbonImmutable, done: int, total: int}>
     */
    #[Computed]
    public function week(): array
    {
        $week = [];

        for ($daysAgo = 0; $daysAgo < self::DAYS_SHOWN; $daysAgo++) {
            $day = CarbonImmutable::today()->subDays($daysAgo);
            $activities = $this->activitiesOf($day);

            $week[] = [
                'day' => $day,
                'done' => $activities->filter(fn (Activity $activity): bool => $activity->endedDone())->count(),
                'total' => $activities->count(),
            ];
        }

        return $week;
    }

    /**
     * Runs every 30 seconds. The page then draws itself again, so the numbers stay fresh.
     */
    public function refreshDashboard(): void {}

    /**
     * The activities of one day that the person may see, each with that day's updates.
     *
     * @return Collection<int, Activity>
     */
    private function activitiesOf(CarbonInterface $day): Collection
    {
        return Activity::query()
            ->visibleTo(Auth::user())
            ->forDay($day->toDateString())
            ->withUpdatesOn($day->toDateString())
            ->orderBy('title')
            ->get();
    }
}
