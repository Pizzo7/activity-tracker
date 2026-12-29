<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityUpdateSeeder extends Seeder
{
    /**
     * Add a small, realistic history so the daily board and the report
     * have something to show on the first login. It is added only when there is no
     * history at all. If one step fails, nothing is kept.
     */
    public function run(): void
    {
        if (ActivityUpdate::exists()) {
            $this->command?->warn('Demo history skipped: there are already updates. Nothing was changed.');

            return;
        }

        DB::transaction(fn () => $this->addHistory());
    }

    /**
     * The story: yesterday, one error-log review was left pending by Ama and
     * finished by Kofi later (a handover), and the gateway check was left
     * pending for today. Today, the gateway is fixed and one check is pending.
     */
    private function addHistory(): void
    {
        $ama = User::where('email', 'ama@example.com')->firstOrFail();
        $kofi = User::where('email', 'kofi@example.com')->firstOrFail();

        // ---- The days before yesterday ----
        // How many activities were finished 6, 5, 4, 3 and 2 days ago, so the dashboard shows a normal week.
        $routine = [
            ActivitySeeder::BACKUP => 'Backup finished with no errors.',
            ActivitySeeder::SMS_COUNT => 'Counts matched in both places.',
            ActivitySeeder::GATEWAY => 'Gateway reachable. No timeouts.',
            ActivitySeeder::ERROR_LOGS => 'Logs reviewed. No critical errors.',
            ActivitySeeder::RECONCILE => 'Totals match the daily report.',
        ];

        foreach ([6 => 4, 5 => 5, 4 => 3, 3 => 5, 2 => 4] as $daysAgo => $finished) {
            $time = now()->subDays($daysAgo)->setTime(8, 30);

            foreach (array_slice($routine, 0, $finished) as $title => $remark) {
                $this->record($title, $time->hour < 11 ? $ama : $kofi, ActivityStatus::Done, $remark, $time);
                $time = $time->copy()->addMinutes(75);
            }
        }

        $yesterday = now()->subDay();

        // ---- Yesterday ----
        $this->record(ActivitySeeder::BACKUP, $kofi, ActivityStatus::Done, 'Backup finished at 02:10 with no errors.', $yesterday->copy()->setTime(8, 45));
        $this->record(ActivitySeeder::SMS_COUNT, $ama, ActivityStatus::Done, 'Counts matched: 48,210 in both places.', $yesterday->copy()->setTime(9, 15));
        $this->record(ActivitySeeder::ERROR_LOGS, $ama, ActivityStatus::Pending, 'Vendor is still sending the logs. Handing over to the afternoon shift.', $yesterday->copy()->setTime(10, 30));
        $this->record(ActivitySeeder::ERROR_LOGS, $kofi, ActivityStatus::Done, 'Logs received and reviewed. No critical errors.', $yesterday->copy()->setTime(15, 40));
        $this->record(ActivitySeeder::GATEWAY, $kofi, ActivityStatus::Pending, 'Some timeouts seen. Needs follow-up tomorrow.', $yesterday->copy()->setTime(16, 20));
        // Note: "Reconcile daily transaction totals" gets no update yesterday on purpose.
        // It shows how an untouched activity appears as pending.

        // ---- Today ----
        $this->record(ActivitySeeder::SMS_COUNT, $ama, ActivityStatus::Pending, 'Waiting for the log export to finish.', now()->subHours(4)->max(today()));
        $this->record(ActivitySeeder::GATEWAY, $kofi, ActivityStatus::Done, 'Timeouts stopped after restarting the connector.', now()->subHours(2)->max(today()));
    }

    /**
     * Save one update with a chosen time, so the history looks natural.
     */
    private function record(
        string $activityTitle,
        User $user,
        ActivityStatus $status,
        ?string $remark,
        CarbonInterface $when,
    ): void {
        // forceCreate lets us set created_at, which normal forms are not allowed to do.
        ActivityUpdate::forceCreate([
            'activity_id' => Activity::where('title', $activityTitle)->value('id'),
            'user_id' => $user->id,
            'work_date' => $when->toDateString(),
            'status' => $status,
            'remark' => $remark,
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }
}
