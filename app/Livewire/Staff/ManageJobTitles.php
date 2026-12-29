<?php

namespace App\Livewire\Staff;

use App\Concerns\RecordsAdminChanges;
use App\Concerns\ShowsSuccess;
use App\Models\JobTitle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The page where an admin keeps the list of job titles.
 */
#[Title('Job titles')]
class ManageJobTitles extends Component
{
    use RecordsAdminChanges;
    use ShowsSuccess;
    use WithPagination;

    private const ROWS_PER_PAGE = 10;

    // The words in the search box. They are kept in the page address.
    #[Url]
    public string $search = '';

    // Is the add/rename window open?
    public bool $showForm = false;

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
     * Runs when someone types in the search box: go back to the first page.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * One page of the titles that match the search, A to Z, with how many people and activities each one has.
     *
     * @return LengthAwarePaginator<int, JobTitle>
     */
    #[Computed]
    public function jobTitles(): LengthAwarePaginator
    {
        return JobTitle::query()
            ->withCount(['users', 'activities'])
            // when() adds a rule only if someone searched.
            ->when(trim($this->search), fn (Builder $query, string $words) => $query->whereLike('name', "%{$words}%"))
            ->orderBy('name')
            ->paginate(self::ROWS_PER_PAGE);
    }

    /**
     * Open an empty form to add a title.
     */
    public function create(): void
    {
        $this->reset('jobTitleId', 'name');
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Open the form with the name of an existing title.
     */
    public function edit(int $id): void
    {
        $this->jobTitleId = $id;
        $this->name = JobTitle::findOrFail($id)->name;
        $this->resetValidation();
        $this->showForm = true;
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
                "You can now choose \"{$this->name}\" for people and activities.",
            );
        } elseif ($jobTitle->wasChanged()) {
            $this->tell(
                "Renamed the job title \"{$oldName}\" to \"{$this->name}\"",
                'Job title renamed',
                "The people and activities of \"{$oldName}\" now have \"{$this->name}\".",
            );
        }

        $this->showForm = false;
    }

    /**
     * Remove a title that no person and no activity has.
     */
    public function delete(int $id): void
    {
        $jobTitle = JobTitle::withCount(['users', 'activities'])->findOrFail($id);

        abort_if($jobTitle->users_count + $jobTitle->activities_count > 0, 403, 'This job title is still in use.');

        $jobTitle->delete();
        $this->tell(
            "Removed the job title \"{$jobTitle->name}\"",
            'Job title removed',
            "\"{$jobTitle->name}\" is no longer in the list.",
        );
        $this->resetPage(); // this could have been the last one on its page
    }

    protected function area(): string
    {
        return 'job titles';
    }

    /**
     * Write the change down and show a message.
     */
    private function tell(string $change, string $heading, string $text): void
    {
        $this->recordChange($change);
        $this->showSuccess($heading, $text);
    }
}
