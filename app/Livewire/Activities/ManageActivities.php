<?php

namespace App\Livewire\Activities;

use App\Actions\TellTheTeam;
use App\Concerns\RecordsAdminChanges;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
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

    // The words in the search box. They are kept in the page address.
    #[Url]
    public string $search = '';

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
     * The list shown on the page: switched-on activities first, then A to Z.
     *
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function activities(): Collection
    {
        return Activity::query()
            ->with('latestUpdate.user')
            ->when(trim($this->search), fn (Builder $query, string $words) => $query->whereAny(['title', 'description'], 'like', "%{$words}%"))
            ->orderByDesc('is_active')
            ->orderBy('title')
            ->get();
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
            $heading = 'Activity added';
        } else {
            $this->change(Activity::findOrFail($this->activityId), $details);
            $heading = 'Changes saved';
        }

        $this->showForm = false;

        Flux::toast(variant: 'success', heading: $heading, text: "\"{$this->title}\" is ".($this->activityId === null ? 'now on the daily board.' : 'up to date.'));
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

        Flux::toast(variant: 'success', heading: $activity->is_active ? 'Activity switched on' : 'Activity switched off', text: match (true) {
            $activity->is_active => "\"{$activity->title}\" is on the daily board again.",
            $activity->latestUpdate?->status === ActivityStatus::Pending => "\"{$activity->title}\" stays on the daily board until its pending work is done.",
            default => "\"{$activity->title}\" has left the daily board. Its history is kept.",
        });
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
