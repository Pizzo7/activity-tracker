<?php

namespace App\Livewire\Activities;

use App\Actions\TellTheTeam;
use App\Concerns\RecordsAdminChanges;
use App\Concerns\ShowsSuccess;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\JobTitle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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
use Livewire\WithPagination;

/**
 * The page where an admin looks after the daily checklist:
 * add an activity, edit it, or switch it on and off.
 */
#[Title('Activities')]
class ManageActivities extends Component
{
    use RecordsAdminChanges;
    use ShowsSuccess;
    use WithPagination;

    private const ROWS_PER_PAGE = 10;

    // How many days back "Added" looks, with the words people see.
    public const ADDED = ['1' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days'];

    public const SHOW = ['on' => 'On the daily board', 'off' => 'Switched off'];

    public const SORT = ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'title' => 'A to Z'];

    // The search and the filters. They are kept in the page address.
    #[Url]
    public string $search = '';

    // The number of a job title, or "everyone".
    #[Url]
    public string $jobTitle = '';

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

    // Who does this work: the number of a job title, or "everyone". Empty means not chosen yet.
    public string $doneBy = '';

    /**
     * Runs before every action on this page. Anyone who is not an admin is stopped here.
     */
    public function boot(): void
    {
        $this->authorize('manage-activities');
    }

    /**
     * Runs when a filter or the order changes: go back to the first page of the list.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'jobTitle', 'added', 'show', 'sort'], true)) {
            $this->resetPage();
        }
    }

    /**
     * One page of the activities that match the search and the filters. Switched-off ones always come last.
     *
     * @return LengthAwarePaginator<int, Activity>
     */
    #[Computed]
    public function activities(): LengthAwarePaginator
    {
        [$column, $direction] = match ($this->sort) {
            'oldest' => ['created_at', 'asc'],
            'title' => ['title', 'asc'],
            default => ['created_at', 'desc'],
        };

        return Activity::query()
            ->with(['creator', 'jobTitle', 'latestUpdate.user'])
            // when() adds a rule only if that filter was used.
            ->when(
                trim($this->search),
                fn (Builder $query, string $words) => $query->whereAny(['title', 'description'], 'like', "%{$words}%"),
            )
            ->when(
                $this->jobTitle,
                fn (Builder $query, string $choice) => $query->ofJobTitle($choice),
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
            ->paginate(self::ROWS_PER_PAGE);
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
     * The job titles to choose from.
     *
     * @return Collection<int, JobTitle>
     */
    #[Computed]
    public function jobTitles(): Collection
    {
        return JobTitle::orderBy('name')->get();
    }

    /**
     * Show every activity again. The order stays the same.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'jobTitle', 'added', 'show');
        $this->resetPage();
    }

    /**
     * Open an empty form to add a new activity.
     */
    public function create(): void
    {
        $this->reset('activityId', 'title', 'description', 'doneBy');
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
        $this->doneBy = (string) ($activity->job_title_id ?? Activity::EVERYONE);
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
            'doneBy' => ['required', Rule::in([Activity::EVERYONE, ...$this->jobTitles()->modelKeys()])],
        ], [
            'doneBy.*' => 'Choose who does this work.',
        ]);

        $details = [
            'title' => $this->title,
            'description' => trim($this->description) ?: null,
            'job_title_id' => $this->doneBy === Activity::EVERYONE ? null : (int) $this->doneBy,
        ];

        if ($this->activityId === null) {
            $activity = Activity::create([...$details, 'created_by' => Auth::id()]);
            app(TellTheTeam::class)->aboutNewActivity($activity, Auth::user());
            $this->recordChange("Added \"{$this->title}\"");
            $this->resetPage(); // the newest is on the first page
            [$heading, $state] = ['Activity added', 'now on the daily board'];
        } else {
            $this->change(Activity::findOrFail($this->activityId), $details);
            $this->leaveEmptyPage();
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

        $this->leaveEmptyPage();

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

        $this->leaveEmptyPage();
        $this->recordChange("Deleted \"{$activity->title}\"");
        $this->showSuccess('Activity deleted', "\"{$activity->title}\" had no updates, so no history is lost.");
    }

    protected function area(): string
    {
        return 'activities';
    }

    /**
     * A change can take away the last activity of a page. Then go back to the first page.
     */
    private function leaveEmptyPage(): void
    {
        if ($this->activities()->isEmpty()) {
            $this->resetPage();
        }

        unset($this->activities); // read the list again when the page is drawn
    }

    /**
     * Save the new details of an activity, and write down what is different.
     *
     * @param  array{title: string, description: string|null, job_title_id: int|null}  $details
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

        if ($activity->wasChanged('job_title_id')) {
            $people = $activity->load('jobTitle')->jobTitle->name ?? 'everyone';
            $this->recordChange("Gave \"{$activity->title}\" to {$people}");
        }
    }
}
