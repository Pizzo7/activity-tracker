<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One status change on one activity, made by one person at one moment.
 * Rows are only ever added, never edited, so the history is trustworthy.
 *
 * @property int $id
 * @property int $activity_id
 * @property int $user_id
 * @property CarbonInterface $work_date     The day this update belongs to
 * @property ActivityStatus $status
 * @property string|null $remark
 * @property CarbonInterface|null $created_at  The exact time the update was made
 */
#[Fillable(['activity_id', 'user_id', 'work_date', 'status', 'remark'])]
class ActivityUpdate extends Model
{
    /**
     * Turn raw database values into proper PHP types.
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'status' => ActivityStatus::class,
        ];
    }

    /**
     * The activity that was updated.
     *
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * The person who made the update (their staff details are on the user).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Only the updates that belong to one day.
     * Use it like this: ActivityUpdate::onDate('2026-12-30')->get()
     *
     * @param Builder<ActivityUpdate> $query
     * @return Builder<ActivityUpdate>
     */
    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $this->scopeBetweenDates($query, $date, $date);
    }

    /**
     * Only the updates between two days, both days included.
     * This powers the report page.
     *
     * @param Builder<ActivityUpdate> $query
     * @return Builder<ActivityUpdate>
     */
    public function scopeBetweenDates(Builder $query, string $from, string $to): Builder
    {
        // "Before the next day" includes all of the last day, and lets MySQL use the index.
        return $query->where('work_date', '>=', $from)
            ->where('work_date', '<', CarbonImmutable::parse($to)->addDay()->toDateString());
    }
}
