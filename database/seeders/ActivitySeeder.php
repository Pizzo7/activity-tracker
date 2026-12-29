<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Adds the demo activities.
 */
class ActivitySeeder extends Seeder
{
    // The activity titles live here once, so other seeders can refer to them safely.
    public const SMS_COUNT = 'Compare daily SMS count with SMS count from logs';

    public const ERROR_LOGS = 'Review application error logs';

    public const BACKUP = 'Confirm overnight database backup completed';

    public const GATEWAY = 'Check SMS gateway connectivity';

    public const RECONCILE = 'Reconcile daily transaction totals with the report';

    public const PAYMENTS = 'Check payment gateway response times';

    public const JOBS = 'Verify that scheduled jobs ran on time';

    public const SERVERS = 'Check server disk space and memory';

    public const FAILED_SMS = 'Review failed SMS deliveries';

    public const PORTALS = 'Confirm that customer portals are reachable';

    public const CERTIFICATES = 'Check SSL certificate expiry dates';

    public const TICKETS = 'Review open support tickets';

    // The work of the systems administrators. The support analysts do the rest, except the tickets.
    public const SYSTEMS_WORK = [self::BACKUP, self::SERVERS, self::CERTIFICATES];

    // The demo history goes this many days back.
    public const DAYS_OF_HISTORY = 60;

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

        $analyst = JobTitle::firstOrCreate(['name' => UserSeeder::ANALYST])->id;
        $systems = JobTitle::firstOrCreate(['name' => UserSeeder::SYSTEMS])->id;

        $activities = [
            self::SMS_COUNT => 'Compare the number of SMS the platform reports for the day with the number counted in the logs. Note any difference.',
            self::ERROR_LOGS => 'Read the application error logs for the last 24 hours and note anything that needs action.',
            self::BACKUP => 'Check that last night\'s database backup finished without errors.',
            self::GATEWAY => 'Confirm the SMS gateway is reachable and responding normally.',
            self::RECONCILE => 'Match the day\'s transaction totals in the system with the daily report.',
            self::PAYMENTS => 'Open the monitoring page and note any response slower than 3 seconds.',
            self::JOBS => 'Check that every scheduled job finished, and restart any that failed.',
            self::SERVERS => 'Each server needs at least 20% free disk space and memory below 85%.',
            self::FAILED_SMS => 'Group the failed messages by network and reason. Report anything unusual.',
            self::PORTALS => 'Sign in to each portal with the test account and open one page.',
            self::CERTIFICATES => 'Note any certificate that expires within 30 days.',
            self::TICKETS => 'Answer new tickets and follow up on those older than 24 hours.',
        ];

        foreach ($activities as $title => $description) {
            // forceCreate lets us pretend it was added earlier, so the demo has past days to look at.
            Activity::forceCreate([
                'title' => $title,
                'description' => $description,
                'job_title_id' => match (true) {
                    $title === self::TICKETS => null, // everyone answers tickets
                    in_array($title, self::SYSTEMS_WORK, true) => $systems,
                    default => $analyst,
                },
                'is_active' => true,
                'created_by' => $adminId,
                'created_at' => today()->subDays(self::DAYS_OF_HISTORY),
            ]);
        }
    }
}
