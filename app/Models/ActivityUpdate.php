<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * One status change on one activity, made by one person at one moment.
 * Rows are only ever added, never edited, so the history is trustworthy.
 *
 * @property int $id
 * @property int $activity_id
 * @property int $user_id
 * @property CarbonInterface $work_date The day this update belongs to
 * @property ActivityStatus $status
 * @property string|null $remark
 * @property CarbonInterface|null $created_at The exact time the update was made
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
     * Only the updates of activities that this person may see.
     *
     * @param  Builder<ActivityUpdate>  $query
     * @return Builder<ActivityUpdate>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('activity', fn (Builder $activities) => $activities->visibleTo($user));
    }

    /**
     * Only the updates that belong to one day.
     * Use it like this: ActivityUpdate::onDate('2026-12-30')->get()
     *
     * @param  Builder<ActivityUpdate>  $query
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
     * @param  Builder<ActivityUpdate>  $query
     * @return Builder<ActivityUpdate>
     */
    public function scopeBetweenDates(Builder $query, string $from, string $to): Builder
    {
        // "Before the next day" includes all of the last day, and lets MySQL use the index.
        return $query->where('work_date', '>=', $from)
            ->where('work_date', '<', CarbonImmutable::parse($to)->addDay()->toDateString());
    }

    /**
     * Only the last update of each activity before one day, however long ago it was.
     * It tells us how the work was left. This powers the handover.
     *
     * @param  Builder<ActivityUpdate>  $query
     * @return Builder<ActivityUpdate>
     */
    public function scopeLastBefore(Builder $query, string $date): Builder
    {
        // Step 1: the last day each activity was updated.
        $lastDays = DB::table('activity_updates')
            ->select('activity_id', DB::raw('MAX(work_date) as last_day'))
            ->where('work_date', '<', $date)
            ->groupBy('activity_id');

        // Step 2: the last update of that day.
        return $query->whereIn('activity_updates.id', fn (QueryBuilder $ids) => $ids
            ->select(DB::raw('MAX(on_last_day.id)'))
            ->from('activity_updates as on_last_day')
            ->joinSub($lastDays, 'last_days', fn (JoinClause $join) => $join
                ->on('last_days.activity_id', '=', 'on_last_day.activity_id')
                ->on('last_days.last_day', '=', 'on_last_day.work_date'))
            ->groupBy('on_last_day.activity_id'));
    }
}
