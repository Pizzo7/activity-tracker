<?php

namespace App\Livewire\Staff;

use App\Concerns\ProfileValidationRules;
use App\Concerns\RecordsAdminChanges;
use App\Models\User;
use App\Notifications\TemporaryPassword;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * The page where an admin looks after staff accounts:
 * add a person, edit their details, or switch their login on and off.
 */
#[Title('Staff')]
class ManageStaff extends Component
{
    use ProfileValidationRules;
    use RecordsAdminChanges;

    // The columns an admin can change, with the words for the list of changes.
    private const COLUMNS = [
        'name' => 'name', 'email' => 'email', 'staff_id' => 'staff ID', 'phone' => 'phone',
        'job_title' => 'job title', 'role' => 'role',
    ];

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

    // Shown to the admin only when the email could not be sent, so they can pass it on themselves.
    #[Locked]
    public ?string $temporaryPassword = null;

    #[Locked]
    public string $temporaryPasswordEmail = '';

    public bool $showTemporaryPassword = false;

    /**
     * Runs before every action on this page. Anyone who is not an admin is stopped here.
     */
    public function boot(): void
    {
        $this->authorize('manage-staff');
    }

    /**
     * Runs once, when the page opens. A link such as /staff?edit=1 opens that person's form at once.
     */
    public function mount(): void
    {
        if (request()->filled('edit')) {
            $this->edit(request()->integer('edit'));
        }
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
        $this->reset('userId', 'name', 'email', 'staffId', 'phone', 'jobTitle', 'role');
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
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Check the form, then save the person.
     */
    public function save(): void
    {
        // Remove extra spaces first, so "AS-0002 " is the same staff ID as "AS-0002".
        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));
        $this->staffId = trim($this->staffId);
        $this->phone = trim($this->phone);
        $this->jobTitle = trim($this->jobTitle);

        $this->validate($this->rules());

        $user = $this->userId === null ? new User : User::findOrFail($this->userId);

        $user->fill([
            'name' => $this->name,
            'email' => $this->email,
            'staff_id' => $this->staffId,
            'phone' => $this->phone,
            'job_title' => $this->jobTitle,
        ]);

        // Admins cannot change their own role, so there is always at least one admin.
        if (! $user->is(Auth::user())) {
            $user->role = $this->role;
        }

        // The admin has checked the address, so there is no email to confirm.
        $user->email_verified_at ??= now();

        // A new person starts with a temporary password. An admin never chooses or knows the final one.
        $password = $user->exists ? null : $user->useTemporaryPassword();

        $user->save();
        $this->recordPerson($user);
        $this->showForm = false;

        if ($password === null) {
            Flux::toast(variant: 'success', heading: 'Changes saved', text: "The details of {$user->name} are up to date.");
        } else {
            $this->sendPassword($user, $password, isNewAccount: true);
        }
    }

    /**
     * Make a new temporary password for a person. The old one stops working at once.
     */
    public function resetPassword(int $id): void
    {
        $user = User::findOrFail($id);

        abort_if($user->is(Auth::user()), 403, 'Change your own password in Settings.');

        $password = $user->useTemporaryPassword();
        $user->save();
        $this->recordChange("Made a new password for {$user->name}");
        $this->showForm = false;

        $this->sendPassword($user, $password, isNewAccount: false);
    }

    /**
     * Forget the temporary password as soon as the admin closes the window.
     */
    public function closeTemporaryPassword(): void
    {
        $this->reset('temporaryPassword', 'temporaryPasswordEmail', 'showTemporaryPassword');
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
        $this->recordChange(($user->is_active ? 'Switched on' : 'Switched off')." {$user->name}");

        Flux::toast(
            variant: 'success',
            heading: $user->is_active ? 'Login switched on' : 'Login switched off',
            text: $user->is_active ? "{$user->name} can log in again." : "{$user->name} can no longer log in. Their history is kept.",
        );
    }

    protected function area(): string
    {
        return 'staff';
    }

    /**
     * Email the login details. When that is not possible, show them to the admin instead,
     * so a problem with the email never leaves someone without a way in.
     */
    private function sendPassword(User $user, string $password, bool $isNewAccount): void
    {
        // "log" writes emails to a file and sends nothing. A password must not end up in there.
        if (config('mail.default') !== 'log') {
            try {
                $user->notify(new TemporaryPassword($password, $isNewAccount));
                Flux::toast(variant: 'success', heading: $isNewAccount ? 'Person added' : 'New password sent', text: "We emailed the login details to {$user->email}.");

                return;
            } catch (Throwable $problem) {
                report($problem);
            }
        }

        $this->temporaryPassword = $password;
        $this->temporaryPasswordEmail = $user->email;
        $this->showTemporaryPassword = true;
    }

    /**
     * Write down that a person was added, or which details changed. Never the password itself.
     */
    private function recordPerson(User $user): void
    {
        if ($user->wasRecentlyCreated) {
            $this->recordChange("Added {$user->name}");

            return;
        }

        $changed = array_intersect_key(self::COLUMNS, $user->getChanges());

        if ($changed !== []) {
            $this->recordChange('Changed the '.Arr::join($changed, ', ', ' and ')." of {$user->name}");
        }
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
        ];
    }
}
