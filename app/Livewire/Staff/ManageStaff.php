<?php

namespace App\Livewire\Staff;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The page where an admin looks after staff accounts:
 * add a person, edit their details, or switch their login on and off.
 */
#[Title('Staff')]
class ManageStaff extends Component
{
    use ProfileValidationRules;

    // Is the add/edit window open?
    public bool $showForm = false;

    // The person being edited. Empty (null) means we are adding someone new.
    #[Locked]
    public ?int $userId = null;

    // These are connected to the boxes in the form.
    public string $name = '';

    public string $email = '';

    public string $staffId = '';

    public string $phone = '';

    public string $jobTitle = '';

    public string $role = User::ROLE_SUPPORT;

    public string $password = '';

    /**
     * Runs before every action on this page. Anyone who is not an admin is stopped here.
     */
    public function boot(): void
    {
        $this->authorize('manage-staff');
    }

    /**
     * Everyone with an account, A to Z.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function people(): Collection
    {
        return User::orderBy('name')->get();
    }

    /**
     * Open an empty form to add a person.
     */
    public function create(): void
    {
        $this->reset('userId', 'name', 'email', 'staffId', 'phone', 'jobTitle', 'role', 'password');
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Open the form filled with a person's details.
     */
    public function edit(int $id): void
    {
        $user = User::findOrFail($id);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->staffId = $user->staff_id ?? '';
        $this->phone = $user->phone ?? '';
        $this->jobTitle = $user->job_title ?? '';
        $this->role = $user->role;
        $this->password = '';
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Check the form, then save the person.
     */
    public function save(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate($this->rules());

        $user = $this->userId === null ? new User : User::findOrFail($this->userId);

        $user->fill([
            'name' => $this->name,
            'email' => $this->email,
            'staff_id' => $this->staffId,
            'phone' => $this->phone,
            'job_title' => $this->jobTitle,
        ]);

        // An empty password box means "keep the old password".
        if ($this->password !== '') {
            $user->password = $this->password;
        }

        // Admins cannot change their own role, so there is always at least one admin.
        if (! $user->is(Auth::user())) {
            $user->role = $this->role;
        }

        // The admin has checked the address, so there is no email to confirm.
        $user->email_verified_at ??= now();

        $user->save();

        $this->reset('showForm', 'password');

        Flux::toast(variant: 'success', text: "{$user->name} saved.");
    }

    /**
     * Switch a person's login on or off. We never delete, so their updates stay in the history.
     */
    public function toggleActive(int $id): void
    {
        $user = User::findOrFail($id);

        abort_if($user->is(Auth::user()), 403, 'You cannot switch off your own account.');

        $user->is_active = ! $user->is_active;
        $user->save();

        Flux::toast(
            variant: 'success',
            text: $user->is_active ? "{$user->name} can log in again." : "{$user->name} can no longer log in.",
        );
    }

    /**
     * What a correct form looks like.
     *
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            ...$this->profileRules($this->userId),
            'staffId' => ['required', 'string', 'max:30', Rule::unique('users', 'staff_id')->ignore($this->userId)],
            'phone' => ['required', 'string', 'max:20'],
            'jobTitle' => ['required', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            // A new person needs a first password. They can change it later in Settings.
            'password' => $this->userId === null || $this->password !== '' ? ['required', 'string', Password::default()] : [],
        ];
    }
}
