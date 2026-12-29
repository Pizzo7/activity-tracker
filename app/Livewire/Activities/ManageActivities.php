<?php

namespace App\Livewire\Activities;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The page where an admin looks after the daily checklist:
 * add an activity, edit it, or switch it on and off.
 */
#[Title('Activities')]
class ManageActivities extends Component
{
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
            Activity::create([...$details, 'created_by' => Auth::id()]);
            $message = 'Activity added.';
        } else {
            Activity::findOrFail($this->activityId)->update($details);
            $message = 'Activity updated.';
        }

        $this->showForm = false;

        $this->dispatch('activities-changed');
        Flux::toast(variant: 'success', text: $message);
    }

    /**
     * Switch an activity on or off. We never delete, so old reports stay complete.
     * If its work is still pending, it stays on the daily board until someone marks it done.
     */
    public function toggleActive(int $id): void
    {
        $activity = Activity::findOrFail($id);

        $activity->update(['is_active' => ! $activity->is_active]);

        $this->dispatch('activities-changed');
        Flux::toast(variant: 'success', text: match (true) {
            $activity->is_active => 'Activity switched on.',
            $activity->latestUpdate?->status === ActivityStatus::Pending => 'Activity switched off. It stays on the daily board until its pending work is done.',
            default => 'Activity switched off.',
        });
    }
}
