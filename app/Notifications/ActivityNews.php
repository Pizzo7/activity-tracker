<?php

namespace App\Notifications;

use App\Models\Activity;
use Illuminate\Notifications\Notification;

/**
 * News about an activity, for the bell and the notifications page. It is saved in the database, not emailed.
 */
class ActivityNews extends Notification
{
    /**
     * @param  string|null  $date  the day to open on the daily board; null means today
     */
    public function __construct(
        private readonly Activity $activity,
        private readonly string $heading,
        private readonly ?string $remark = null,
        private readonly ?string $date = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['database'];
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'activity_id' => $this->activity->id,
            'title' => $this->activity->title,
            'heading' => $this->heading,
            'remark' => $this->remark,
            'date' => $this->date,
        ];
    }
}
