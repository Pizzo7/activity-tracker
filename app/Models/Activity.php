<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use Carbon\CarbonImmutable;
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
 * @property int|null $created_by
 */
// Only these columns may be filled in from a form. Anything else is ignored (a safety rule).
#[Fillable(['title', 'description', 'is_active', 'created_by'])]
class Activity extends Model
{
    /**
     * Turn raw database values into proper PHP types.
     * The database stores is_active as 0 or 1; we want true or false.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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
     * Every status update ever made on this activity (its history).
     *
     * @return HasMany<ActivityUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(ActivityUpdate::class);
    }

    /**
     * The newest status update on this activity.
     *
     * @return HasOne<ActivityUpdate, $this>
     */
    public function latestUpdate(): HasOne
    {
        return $this->hasOne(ActivityUpdate::class)->latestOfMany();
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
     * 1. those switched on and already added by that day,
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
            ->where(fn (Builder $query) => $query->active()->where('created_at', '<', $nextDay))
            ->orWhereHas('updates', fn (Builder $updates) => $updates->onDate($date))
            ->orWhereHas('updates', fn (Builder $updates) => $updates->lastBefore($date)->where('status', ActivityStatus::Pending)));
    }
}
