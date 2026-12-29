<?php

namespace App\Livewire\Staff;

use App\Concerns\RecordsAdminChanges;
use App\Concerns\ShowsSuccess;
use App\Models\JobTitle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The window on the Staff page where an admin keeps the list of job titles.
 */
class ManageJobTitles extends Component
{
    use RecordsAdminChanges;
    use ShowsSuccess;

    // The title being renamed. Empty (null) means we are adding a new one.
    #[Locked]
    public ?int $jobTitleId = null;

    public string $name = '';

    /**
     * Runs before every action. Anyone who is not an admin is stopped here.
     */
    public function boot(): void
    {
        $this->authorize('manage-staff');
    }

    /**
     * All the titles, A to Z, with how many people have each one.
     *
     * @return Collection<int, JobTitle>
     */
    #[Computed]
    public function jobTitles(): Collection
    {
        return JobTitle::withCount('users')->orderBy('name')->get();
    }

    public function edit(int $id): void
    {
        $this->jobTitleId = $id;
        $this->name = JobTitle::findOrFail($id)->name;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('jobTitleId', 'name');
        $this->resetValidation();
    }

    /**
     * Add a new title, or give an old one a new name. Everyone who has it gets the new name.
     */
    public function save(): void
    {
        $this->name = trim($this->name);

        $this->validate(
            ['name' => ['required', 'string', 'max:100', Rule::unique('job_titles', 'name')->ignore($this->jobTitleId)]],
            ['name.required' => 'Type a job title.', 'name.unique' => 'This job title is already in the list.'],
        );

        $jobTitle = $this->jobTitleId === null ? new JobTitle : JobTitle::findOrFail($this->jobTitleId);
        $oldName = $jobTitle->name;
        $jobTitle->fill(['name' => $this->name])->save();

        if ($jobTitle->wasRecentlyCreated) {
            $this->tell(
                "Added the job title \"{$this->name}\"",
                'Job title added',
                "You can now choose \"{$this->name}\" for a person.",
            );
        } elseif ($jobTitle->wasChanged()) {
            $this->tell(
                "Renamed the job title \"{$oldName}\" to \"{$this->name}\"",
                'Job title renamed',
                "Everyone who had \"{$oldName}\" now has \"{$this->name}\".",
            );
        }

        $this->cancel();
    }

    /**
     * Remove a title that nobody has.
     */
    public function delete(int $id): void
    {
        $jobTitle = JobTitle::withCount('users')->findOrFail($id);

        abort_if($jobTitle->users_count > 0, 403, 'People still have this job title.');

        $jobTitle->delete();
        $this->tell(
            "Removed the job title \"{$jobTitle->name}\"",
            'Job title removed',
            "\"{$jobTitle->name}\" is no longer in the list.",
        );
        $this->cancel();
    }

    protected function area(): string
    {
        return 'staff';
    }

    /**
     * Write the change down, show a message, and let the Staff page behind this window refresh.
     */
    private function tell(string $change, string $heading, string $text): void
    {
        $this->recordChange($change);
        $this->dispatch('job-titles-changed');
        $this->showSuccess($heading, $text);
    }
}
