<?php

namespace App\Livewire\Activities;

use App\Actions\TellTheTeam;
use App\Concerns\RecordsAdminChanges;
use App\Concerns\ShowsSuccess;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The page where an admin looks after the daily checklist:
 * add an activity, edit it, or switch it on and off.
 */
#[Title('Activities')]
class ManageActivities extends Component
{
    use RecordsAdminChanges;
    use ShowsSuccess;

    // How many days back "Added" looks, with the words people see.
    public const ADDED = ['1' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days'];

    public const SHOW = ['on' => 'On the daily board', 'off' => 'Switched off'];

    public const SORT = ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'title' => 'A to Z'];

    // The search and the filters. They are kept in the page address.
    #[Url]
    public string $search = '';

    #[Url]
    public string $added = '';

    #[Url]
    public string $show = '';

    #[Url]
    public string $sort = 'newest';

    // Is the add/edit window open?
    public bool $showForm = false;

    // The activity being edited. Empty (null) means we are adding a new one.
    // Locked: the browser is not allowed to change this value.
    #[Locked]
    public ?int $activityId = null;

    // These two are connected to the boxes in the form.
    public string $title = '';

    public string $description = '';

    /**
     * Runs before every action on this page. Anyone who is not an admin is stopped here.
     */
    public function boot(): void
    {
        $this->authorize('manage-activities');
    }

    /**
     * The activities that match the search and the filters. Switched-off ones always come last.
     *
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function activities(): Collection
    {
        [$column, $direction] = match ($this->sort) {
            'oldest' => ['created_at', 'asc'],
            'title' => ['title', 'asc'],
            default => ['created_at', 'desc'],
        };

        return Activity::query()
            ->with(['creator', 'latestUpdate.user'])
            // when() adds a rule only if that filter was used.
            ->when(
                trim($this->search),
                fn (Builder $query, string $words) => $query->whereAny(['title', 'description'], 'like', "%{$words}%"),
            )
            ->when(
                isset(self::ADDED[$this->added]),
                fn (Builder $query) => $query->where('created_at', '>=', today()->subDays((int) $this->added - 1)),
            )
            ->when(
                isset(self::SHOW[$this->show]),
                fn (Builder $query) => $query->where('is_active', $this->show === 'on'),
            )
            ->orderByDesc('is_active')
            ->orderBy($column, $direction)
            ->orderBy('title') // several can be added at the same moment
            ->get();
    }

    /**
     * How many activities there are without any search or filter.
     */
    #[Computed]
    public function total(): int
    {
        return Activity::count();
    }

    /**
     * Show every activity again. The order stays the same.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'added', 'show');
    }

    /**
     * Open an empty form to add a new activity.
     */
    public function create(): void
    {
        $this->reset('activityId', 'title', 'description');
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Open the form filled with an existing activity.
     */
    public function edit(int $id): void
    {
        $activity = Activity::findOrFail($id);

        $this->activityId = $activity->id;
        $this->title = $activity->title;
        $this->description = $activity->description ?? '';
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Check the form, then save it as a new activity or as a change to an old one.
     */
    public function save(): void
    {
        $this->title = trim($this->title);

        $this->validate([
            // Two activities cannot share a title. When editing, ignore the activity itself.
            'title' => ['required', 'string', 'max:150', Rule::unique('activities', 'title')->ignore($this->activityId)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $details = [
            'title' => $this->title,
            'description' => trim($this->description) ?: null,
        ];

        if ($this->activityId === null) {
            $activity = Activity::create([...$details, 'created_by' => Auth::id()]);
            app(TellTheTeam::class)->aboutNewActivity($activity, Auth::user());
            $this->recordChange("Added \"{$this->title}\"");
            [$heading, $state] = ['Activity added', 'now on the daily board'];
        } else {
            $this->change(Activity::findOrFail($this->activityId), $details);
            [$heading, $state] = ['Changes saved', 'up to date'];
        }

        $this->showForm = false;

        $this->showSuccess($heading, "\"{$this->title}\" is {$state}.");
    }

    /**
     * Switch an activity on or off. We never delete, so old reports stay complete.
     * If its work is still pending, it stays on the daily board until someone marks it done.
     */
    public function toggleActive(int $id): void
    {
        $activity = Activity::findOrFail($id);

        $activity->update([
            'is_active' => ! $activity->is_active,
            'switched_off_at' => $activity->is_active ? now() : null, // was it on until now?
        ]);

        $this->recordChange(($activity->is_active ? 'Switched on' : 'Switched off')." \"{$activity->title}\"");

        $isStillPending = $activity->latestUpdate?->status === ActivityStatus::Pending;

        $this->showSuccess($activity->is_active ? 'Activity switched on' : 'Activity switched off', match (true) {
            $activity->is_active => "\"{$activity->title}\" is on the daily board again.",
            $isStillPending => "\"{$activity->title}\" stays on the daily board until its pending work is done.",
            default => "\"{$activity->title}\" has left the daily board. Its history is kept.",
        });
    }

    /**
     * Delete an activity that was added by mistake. Once it has an update it has a history,
     * and then it can only be switched off.
     */
    public function delete(int $id): void
    {
        $activity = Activity::findOrFail($id);

        abort_if($activity->updates()->exists(), 403, 'This activity has a history. Switch it off instead.');

        DB::transaction(function () use ($activity) {
            DatabaseNotification::where('data->activity_id', $activity->id)->delete();
            $activity->delete();
        });

        $this->recordChange("Deleted \"{$activity->title}\"");
        $this->showSuccess('Activity deleted', "\"{$activity->title}\" had no updates, so no history is lost.");
    }

    protected function area(): string
    {
        return 'activities';
    }

    /**
     * Save the new details of an activity, and write down what is different.
     *
     * @param  array{title: string, description: string|null}  $details
     */
    private function change(Activity $activity, array $details): void
    {
        $oldTitle = $activity->title;
        $activity->update($details);

        if ($activity->wasChanged('title')) {
            $this->recordChange("Renamed \"{$oldTitle}\" to \"{$activity->title}\"");
        }

        if ($activity->wasChanged('description')) {
            $this->recordChange("Changed the instructions of \"{$activity->title}\"");
        }
    }
}
