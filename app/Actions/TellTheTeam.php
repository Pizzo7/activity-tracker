<?php

namespace App\Actions;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use App\Notifications\ActivityNews;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Decides which news the team gets. Not every update is news, or people would stop reading them:
 * only work that is left pending, pending work that is finished, and a new activity.
 */
class TellTheTeam
{
    // Old notifications are removed by themselves after this many days.
    public const DAYS_KEPT = 30;

    /**
     * Someone updated an activity.
     */
    public function aboutUpdate(ActivityUpdate $update): void
    {
        $name = $update->user->name;
        $activity = $update->activity;

        if ($update->status === ActivityStatus::Pending) {
            // Opens today's board, because that is where the next person continues.
            $news = new ActivityNews($activity, "{$name} left this pending", $update->remark);
            $this->tell($activity, $update->user, $news);
        } elseif ($this->wasPendingBefore($update)) {
            $day = $update->work_date->toDateString();
            $news = new ActivityNews($activity, "{$name} finished this", $update->remark, $day);
            $this->tell($activity, $update->user, $news);
        }
    }

    /**
     * An admin added an activity.
     */
    public function aboutNewActivity(Activity $activity, User $admin): void
    {
        $news = new ActivityNews($activity, "{$admin->name} added this activity", $activity->description);
        $this->tell($activity, $admin, $news);
    }

    /**
     * Was the work still pending until this update?
     */
    private function wasPendingBefore(ActivityUpdate $update): bool
    {
        return ActivityUpdate::where('activity_id', $update->activity_id)
            ->where('id', '<', $update->id)
            ->where('work_date', '<=', $update->work_date) // a later day says nothing about this one
            ->latest('work_date')
            ->latest('id')
            ->first()?->status === ActivityStatus::Pending;
    }

    /**
     * Send it to everyone who can log in and may see this activity, except the person who did it.
     */
    private function tell(Activity $activity, User $author, ActivityNews $news): void
    {
        DatabaseNotification::where('created_at', '<', now()->subDays(self::DAYS_KEPT))->delete();

        $people = User::whoSee($activity)->where('is_active', true)->whereKeyNot($author->id)->get();

        Notification::send($people, $news);
    }
}
