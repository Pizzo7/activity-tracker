<?php

namespace App\Livewire;

use App\Concerns\ChecksDates;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The daily board: every activity for one day, its status,
 * and the full story of who updated it, what they said and when.
 */
#[Title('Daily board')]
class DailyBoard extends Component
{
    use ChecksDates;

    // How far back we look for work that was left pending.
    private const CARRY_OVER_DAYS = 7;

    // The day on screen, like "2026-12-29". It is also in the page address, so a day can be shared as a link.
    #[Url]
    public string $date = '';

    // Is the update window open, and for which activity?
    public bool $showForm = false;

    #[Locked]
    public ?int $activityId = null;

    // These two are connected to the update form.
    public string $status = '';

    public string $remark = '';

    /**
     * Runs once, when the page is first opened.
     */
    public function mount(): void
    {
        $this->date = $this->cleanDate($this->date);
    }

    /**
     * Runs every time the person picks another day.
     */
    public function updatedDate(): void
    {
        $this->date = $this->cleanDate($this->date);
        $this->showForm = false;
    }

    /**
     * The day on screen, as a real date.
     */
    #[Computed]
    public function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date);
    }

    /**
     * Can this day still be updated? Only today and yesterday.
     * Yesterday stays open so a night shift can finish its list after midnight.
     * Older days are read-only, so nobody can rewrite history.
     */
    #[Computed]
    public function isOpen(): bool
    {
        return $this->day()->greaterThanOrEqualTo(CarbonImmutable::yesterday());
    }

    /**
     * The activities for this day, each one with that day's updates (oldest first).
     *
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function activities(): Collection
    {
        return Activity::query()
            ->forDay($this->date)
            ->with(['updates' => function (HasMany $updates) {
                $updates->onDate($this->date)->with('user')->orderBy('id');
            }])
            ->orderBy('title')
            ->get();
    }

    /**
     * The last thing said about each activity in the days before this one.
     * The board uses it to show work that was left pending.
     *
     * @return Collection<int, ActivityUpdate>
     */
    #[Computed]
    public function previousUpdates(): Collection
    {
        return ActivityUpdate::query()
            ->betweenDates(
                $this->day()->subDays(self::CARRY_OVER_DAYS)->toDateString(),
                $this->day()->subDay()->toDateString(),
            )
            ->with('user')
            ->orderBy('work_date')
            ->orderBy('id')
            ->get()
            ->keyBy('activity_id'); // later rows replace earlier ones, so only the last one stays
    }

    /**
     * The day line at the top of the board: one lane per person, with a mark for each update.
     *
     * @return list<array{name: string, marks: list<array{minute: int, done: bool, label: string}>}>
     */
    #[Computed]
    public function lanes(): array
    {
        $lanes = [];

        foreach ($this->activities() as $activity) {
            foreach ($activity->updates as $update) {
                $time = $update->created_at;

                // An update saved after midnight has no place on this day's line.
                if ($time === null || ! $time->isSameDay($this->day())) {
                    continue;
                }

                $lanes[$update->user_id]['name'] = $update->user->name;
                $lanes[$update->user_id]['marks'][] = [
                    'minute' => $time->hour * 60 + $time->minute,
                    'done' => $update->status === ActivityStatus::Done,
                    'label' => "{$time->format('H:i')} {$activity->title}: {$update->status->label()}",
                ];
            }
        }

        // The person who started first comes first.
        usort($lanes, fn (array $a, array $b): int => min(array_column($a['marks'], 'minute')) <=> min(array_column($b['marks'], 'minute')));

        return $lanes;
    }

    /**
     * Runs every 30 seconds, so everyone sees new updates. The bell is told to count again too.
     */
    public function refreshBoard(): void
    {
        $this->dispatch('activities-changed');
    }

    /**
     * Open the update window for one activity.
     */
    public function startUpdate(int $activityId): void
    {
        $this->activityId = Activity::forDay($this->date)->findOrFail($activityId)->id;
        $this->status = ActivityStatus::Done->value;
        $this->remark = '';
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Save the update as a NEW row. Earlier updates are never changed.
     */
    public function saveUpdate(): void
    {
        abort_unless($this->isOpen(), 403, 'This day is closed.');

        $activity = Activity::forDay($this->date)->findOrFail($this->activityId);

        $this->remark = trim($this->remark);

        $this->validate([
            'status' => ['required', Rule::enum(ActivityStatus::class)],
            // The next person must know why something is still pending.
            'remark' => [Rule::requiredIf($this->status === ActivityStatus::Pending->value), 'string', 'max:1000'],
        ], [
            'remark.required' => 'Say why it is still pending, so the next person can continue.',
        ]);

        ActivityUpdate::create([
            'activity_id' => $activity->id,
            'user_id' => Auth::id(), // taken from the login, never from the form
            'work_date' => $this->date,
            'status' => $this->status,
            'remark' => $this->remark ?: null,
        ]);

        $this->showForm = false;
        $this->dispatch('activities-changed');

        Flux::toast(variant: 'success', text: 'Update saved.');
    }

    /**
     * Accept only a real date that is not in the future. Anything else becomes today.
     */
    private function cleanDate(string $date): string
    {
        $today = CarbonImmutable::today()->toDateString();

        return $this->isRealDate($date) && $date <= $today ? $date : $today;
    }
}
