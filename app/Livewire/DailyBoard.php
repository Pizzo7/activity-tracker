<?php

namespace App\Livewire;

use App\Actions\TellTheTeam;
use App\Concerns\ChecksDates;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

    // The day the list shows, like "2026-12-29". It is also in the page address, so a day can be shared as a link.
    #[Url]
    public string $date = '';

    // Is the update window open, and for which activity?
    public bool $showForm = false;

    #[Locked]
    public ?int $activityId = null;

    // The date of today when the page last looked. It tells us that a new day has started.
    #[Locked]
    public string $today = '';

    // The last update the person could see when they opened the form.
    #[Locked]
    public ?int $lastSeenUpdateId = null;

    // These two are connected to the update form.
    public string $status = '';

    public string $remark = '';

    /**
     * Runs once, when the page is first opened.
     */
    public function mount(): void
    {
        $this->today = CarbonImmutable::today()->toDateString();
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
        return Activity::query()->forDay($this->date)->withUpdatesOn($this->date)->orderBy('title')->get();
    }

    /**
     * The last update of each activity before this day.
     * The board uses it to show work that was left pending.
     *
     * @return Collection<int, ActivityUpdate>
     */
    #[Computed]
    public function previousUpdates(): Collection
    {
        return ActivityUpdate::query()
            ->lastBefore($this->date)
            ->with('user')
            ->get()
            ->keyBy('activity_id');
    }

    /**
     * Every update the team made for this day, newest first. This is what the next shift reads.
     *
     * @return Collection<int, ActivityUpdate>
     */
    #[Computed]
    public function updates(): Collection
    {
        return ActivityUpdate::query()
            ->onDate($this->date)
            ->with(['user.jobTitle', 'activity'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Runs every 30 seconds, so everyone sees new updates. The bell is told to count again too.
     */
    public function refreshBoard(): void
    {
        $this->moveToNewDay();
    }

    /**
     * Open the update window for one activity.
     */
    public function startUpdate(int $activityId): void
    {
        $this->moveToNewDay();

        $this->activityId = Activity::forDay($this->date)->findOrFail($activityId)->id;
        $this->lastSeenUpdateId = $this->lastUpdateOf($this->activityId)?->id;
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
        if ($this->moveToNewDay()) {
            return; // the form now shows the new day, so the person can check it first
        }

        abort_unless($this->isOpen(), 403, 'This day is closed.');

        $activity = Activity::forDay($this->date)->findOrFail($this->activityId);

        if ($this->colleagueWasFaster($activity->id)) {
            return;
        }

        $this->remark = trim($this->remark);

        $this->validate([
            'status' => ['required', Rule::enum(ActivityStatus::class)],
            // The next person must know why something is still pending.
            'remark' => [Rule::requiredIf($this->status === ActivityStatus::Pending->value), 'string', 'max:1000'],
        ], [
            'remark.required' => 'Say why it is still pending, so the next person can continue.',
        ]);

        $update = ActivityUpdate::create([
            'activity_id' => $activity->id,
            'user_id' => Auth::id(), // taken from the login, never from the form
            'work_date' => $this->date,
            'status' => $this->status,
            'remark' => $this->remark ?: null,
        ]);

        app(TellTheTeam::class)->aboutUpdate($update);

        $this->showForm = false;

        Flux::toast(variant: 'success', heading: 'Update saved', text: "{$activity->title} is now marked ".Str::lower(ActivityStatus::from($this->status)->label()).'.');
    }

    /**
     * A page can stay open overnight. When a new day starts, a board that showed "today" moves along,
     * so nothing is saved to the wrong day. A day that the person chose themselves stays.
     */
    private function moveToNewDay(): bool
    {
        $today = CarbonImmutable::today()->toDateString();

        if ($this->today === $today) {
            return false;
        }

        $showedToday = $this->date === $this->today;
        $this->today = $today;

        if (! $showedToday) {
            return false;
        }

        $this->date = $today;
        unset($this->day, $this->isOpen, $this->activities, $this->previousUpdates, $this->updates);

        if ($this->showForm) {
            $this->lastSeenUpdateId = $this->lastUpdateOf($this->activityId)?->id;
            $this->addError('notice', "A new day has started. This will be saved for {$this->day()->format('l j F')}. Press Save again if that is right.");
        }

        return true;
    }

    /**
     * Did a colleague update this activity while the form was open? Then say so once, before saving.
     */
    private function colleagueWasFaster(int $activityId): bool
    {
        $last = $this->lastUpdateOf($activityId);

        if ($last === null || $last->id === $this->lastSeenUpdateId) {
            return false;
        }

        $this->lastSeenUpdateId = $last->id;
        $this->addError('notice', "{$last->user->name} marked this ".strtolower($last->status->label())." at {$last->created_at?->format('H:i')}. Press Save again if your update is still right.");

        return true;
    }

    /**
     * The last update of one activity on the day of this board.
     */
    private function lastUpdateOf(?int $activityId): ?ActivityUpdate
    {
        return ActivityUpdate::onDate($this->date)->where('activity_id', $activityId)->with('user')->latest('id')->first();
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
