<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use SensitiveParameter;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $staff_id
 * @property string|null $phone
 * @property int|null $job_title_id
 * @property-read JobTitle|null $jobTitle
 * @property string $role
 * @property bool $is_active
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property CarbonInterface|null $temporary_password_until
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
// NOTE: 'role' and 'is_active' are deliberately NOT in this list. If they were, someone could
// make themselves an admin by adding a hidden field to a form. They are set in code only.
#[Fillable(['name', 'email', 'password', 'staff_id', 'phone', 'job_title_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    // The two roles in the system. Use these names instead of typing the words by hand.
    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPPORT = 'support';

    // Each role with the name people see.
    public const ROLES = [
        self::ROLE_SUPPORT => 'Support staff',
        self::ROLE_ADMIN => 'Admin',
    ];

    // How long a temporary password works.
    public const TEMPORARY_PASSWORD_DAYS = 3;

    /**
     * A new person starts as support staff who can log in.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_SUPPORT,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'temporary_password_until' => 'datetime',
        ];
    }

    /**
     * What this person does in the organisation.
     *
     * @return BelongsTo<JobTitle, $this>
     */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    /**
     * Every status update this person has made.
     *
     * @return HasMany<ActivityUpdate, $this>
     */
    public function activityUpdates(): HasMany
    {
        return $this->hasMany(ActivityUpdate::class);
    }

    /**
     * Is this person an admin? Admins can manage activities and staff.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Only the people who may see this activity. It is the same rule as Activity::visibleTo(),
     * asked the other way round: admins, and those with the right job title.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeWhoSee(Builder $query, Activity $activity): Builder
    {
        if ($activity->job_title_id === null) {
            return $query; // it is for everyone
        }

        return $query->where(fn (Builder $query) => $query
            ->where('role', self::ROLE_ADMIN)
            ->orWhere('job_title_id', $activity->job_title_id));
    }

    /**
     * Give this person a new temporary password, and return it so it can be sent to them.
     * It has no symbols, so it is easy to copy from an email.
     */
    public function useTemporaryPassword(): string
    {
        $password = Str::password(14, symbols: false);

        $this->password = $password;
        $this->temporary_password_until = now()->addDays(self::TEMPORARY_PASSWORD_DAYS);

        return $password;
    }

    /**
     * Save a password that the person chose themselves.
     */
    public function useOwnPassword(string $password): void
    {
        $this->password = $password;
        $this->temporary_password_until = null;
    }

    /**
     * Does this person still have to choose their own password?
     */
    public function hasTemporaryPassword(): bool
    {
        return $this->temporary_password_until !== null;
    }

    /**
     * Send the "Forgot password" email after the page has answered. The answer then takes the
     * same time for every email address, so nobody can use it to find out who works here.
     */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        defer(fn () => $this->notify(new ResetPassword($token)));
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
