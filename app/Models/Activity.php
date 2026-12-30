<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One standing daily job for the support team,
 * for example "Compare daily SMS count with the logs".
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property bool $is_active
 * @property CarbonInterface|null $switched_off_at
 * @property CarbonInterface|null $created_at
 * @property int|null $created_by
 * @property int|null $job_title_id
 * @property-read JobTitle|null $jobTitle
 */
// Only these columns may be filled in from a form. Anything else is ignored (a safety rule).
#[Fillable(['title', 'description', 'job_title_id', 'is_active', 'switched_off_at', 'created_by'])]
class Activity extends Model
{
    // The choice for work that does not belong to one job title. The database keeps it as null.
    public const EVERYONE = 'everyone';

    /**
     * Turn raw database values into proper PHP types.
     * The database stores is_active as 0 or 1; we want true or false.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'switched_off_at' => 'datetime',
        ];
    }

    /**
     * The admin who added this activity.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The people who do this work. Empty (null) means everyone does it.
     *
     * @return BelongsTo<JobTitle, $this>
     */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    /**
     * Every status update ever made on this activity (its history).
     *
     * @return HasMany<ActivityUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(ActivityUpdate::class);
    }

    /**
     * The newest status update on this activity: the latest day first, then the latest saved on that day.
     *
     * @return HasOne<ActivityUpdate, $this>
     */
    public function latestUpdate(): HasOne
    {
        return $this->hasOne(ActivityUpdate::class)->latestOfMany(['work_date', 'id']);
    }

    /**
     * Is this activity done? The last of its loaded updates decides, and no update means it is not done.
     * Load the updates of one day first, in order, and the answer is for that day.
     */
    public function endedDone(): bool
    {
        return $this->updates->last()?->status === ActivityStatus::Done;
    }

    /**
     * Shortcut for "only the activities that are switched on".
     * Use it like this: Activity::active()->get()
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Only the activities that this person may see: those of their own job title, and those for everyone.
     * An admin sees them all. Every page uses this one rule.
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(fn (Builder $query) => $query
            ->whereNull('job_title_id')
            ->orWhere('job_title_id', $user->job_title_id));
    }

    /**
     * Only the activities of one job title: its number, or "everyone" for the work that everyone does.
     * The filters on the Activities page and in the reports use it.
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeOfJobTitle(Builder $query, string $choice): Builder
    {
        return $query->where('job_title_id', $choice === self::EVERYONE ? null : (int) $choice);
    }

    /**
     * The days between two dates when this activity was on the list, newest first.
     *
     * @return list<string>
     */
    public function daysOnList(string $from, string $to): array
    {
        $first = max($from, (string) $this->created_at?->toDateString());

        // A switched-off activity was last on the list the day before it was switched off.
        $last = $this->is_active ? $to : min($to, (string) $this->switched_off_at?->subDay()->toDateString());

        if ($last === '') {
            return []; // switched off, but we do not know when
        }

        $days = [];

        for ($day = CarbonImmutable::parse($last); $day->toDateString() >= $first; $day = $day->subDay()) {
            $days[] = $day->toDateString();
        }

        return $days;
    }

    /**
     * Load each activity together with its updates of one day, oldest first.
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeWithUpdatesOn(Builder $query, string $date): Builder
    {
        return $query->with(['updates' => fn (HasMany $updates) => $updates->onDate($date)->with('user')->orderBy('id')]);
    }

    /**
     * The activities that belong on the board for one day:
     * 1. those already added by that day, and still switched on at the end of it,
     * 2. those updated that day (so a switched-off activity keeps its history),
     * 3. those left pending before that day, even if they are now switched off.
     *    Unfinished work must never disappear from the handover.
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeForDay(Builder $query, string $date): Builder
    {
        $nextDay = CarbonImmutable::parse($date)->addDay()->toDateString();

        return $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where('created_at', '<', $nextDay)
                ->where(fn (Builder $query) => $query->active()->orWhere('switched_off_at', '>=', $nextDay)))
            ->orWhereHas('updates', fn (Builder $updates) => $updates->onDate($date))
            ->orWhereHas('updates', fn (Builder $updates) => $updates
                ->lastBefore($date)
                ->where('status', ActivityStatus::Pending)));
    }
}
