<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivitySeeder extends Seeder
{
    // The activity titles live here once, so other seeders can refer to them safely.
    public const SMS_COUNT = 'Compare daily SMS count with SMS count from logs';

    public const ERROR_LOGS = 'Review application error logs';

    public const BACKUP = 'Confirm overnight database backup completed';

    public const GATEWAY = 'Check SMS gateway connectivity';

    public const RECONCILE = 'Reconcile daily transaction totals with the report';

    /**
     * Create the standing daily checklist, but only when there are no activities at all.
     * Existing activities are never changed. If one step fails, no activity is kept.
     */
    public function run(): void
    {
        if (Activity::exists()) {
            $this->command?->warn('Demo activities skipped: there are already activities. Nothing was changed.');

            return;
        }

        DB::transaction(fn () => $this->addActivities());
    }

    private function addActivities(): void
    {
        $adminId = User::where('role', User::ROLE_ADMIN)->value('id');

        $activities = [
            self::SMS_COUNT => 'Compare the number of SMS the platform reports for the day with the number counted in the logs. Note any difference.',
            self::ERROR_LOGS => 'Read the application error logs for the last 24 hours and note anything that needs action.',
            self::BACKUP => 'Check that last night\'s database backup finished without errors.',
            self::GATEWAY => 'Confirm the SMS gateway is reachable and responding normally.',
            self::RECONCILE => 'Match the day\'s transaction totals in the system with the daily report.',
        ];

        foreach ($activities as $title => $description) {
            // forceCreate lets us pretend it was added a week ago, so the demo has past days to look at.
            Activity::forceCreate([
                'title' => $title,
                'description' => $description,
                'is_active' => true,
                'created_by' => $adminId,
                'created_at' => today()->subWeek(),
            ]);
        }
    }
}
