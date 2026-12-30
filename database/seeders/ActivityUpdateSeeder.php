<?php

namespace Database\Seeders;

use App\Actions\TellTheTeam;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Adds two months of demo history to the demo activities.
 */
class ActivityUpdateSeeder extends Seeder
{
    /**
     * What people write about each activity. "#" becomes a number that is different every day.
     */
    private const REMARKS = [
        ActivitySeeder::SMS_COUNT => [
            'done' => [
                'Counts matched: # in both places.',
                'Difference of 12 found and explained: test messages. Total #.',
                'Matched after refreshing the report: #.',
            ],
            'pending' => [
                'The log export is still running.',
                'The platform shows # but the logs show fewer. Checking with the vendor.',
            ],
        ],
        ActivitySeeder::ERROR_LOGS => [
            'done' => [
                'No critical errors.',
                'Two timeouts found, both recovered by themselves.',
                'One repeated warning reported to the developers.',
            ],
            'pending' => ['Vendor is still sending the logs.', 'Found an unknown error. Waiting for the developers.'],
        ],
        ActivitySeeder::BACKUP => [
            'done' => [
                'Backup finished with no errors.',
                'Finished 20 minutes later than usual, no errors.',
                'Finished and a test restore worked.',
            ],
            'pending' => ['The backup is still running.', 'The backup stopped halfway. Started again.'],
        ],
        ActivitySeeder::GATEWAY => [
            'done' => [
                'Gateway reachable. No timeouts.',
                'One short timeout, normal again after a minute.',
                'Reachable, average response under 1 second.',
            ],
            'pending' => ['Some timeouts seen. Watching it.', 'One route is down. The network has been told.'],
        ],
        ActivitySeeder::RECONCILE => [
            'done' => [
                'Totals match the daily report.',
                'Matched after adding two late transactions.',
                'Matched: # transactions.',
            ],
            'pending' => ['The daily report has not arrived yet.', 'A small difference. Asked finance to check.'],
        ],
        ActivitySeeder::PAYMENTS => [
            'done' => [
                'All responses under 2 seconds.',
                'Slow for ten minutes this morning, normal now.',
                'No slow responses.',
            ],
            'pending' => ['Responses are slow. Provider has been called.', 'The monitoring page does not open.'],
        ],
        ActivitySeeder::JOBS => [
            'done' => [
                'All jobs finished on time.',
                'One job failed and worked after a restart.',
                'All jobs finished. The report job took longer than usual.',
            ],
            'pending' => ['The invoice job is still running.', 'One job fails again after a restart.'],
        ],
        ActivitySeeder::SERVERS => [
            'done' => [
                'All servers are within the limits.',
                'Old logs removed from one server. Space is fine again.',
                'Memory was high on one server, normal after a restart.',
            ],
            'pending' => [
                'One server has little space left. Cleaning up.',
                'Memory stays high on one server. Investigating.',
            ],
        ],
        ActivitySeeder::FAILED_SMS => [
            'done' => [
                'Normal level: mostly wrong numbers.',
                'A few more than usual on one network, solved now.',
                'Nothing unusual. # messages checked.',
            ],
            'pending' => [
                'Many failures on one network. Waiting for their answer.',
                'The failure report is incomplete. Asked for a new one.',
            ],
        ],
        ActivitySeeder::PORTALS => [
            'done' => [
                'All portals open and sign-in works.',
                'All fine. One portal was a little slow.',
                'All portals checked with the test account.',
            ],
            'pending' => [
                'One portal shows an error after sign-in.',
                'The test account is locked. Asked for a reset.',
            ],
        ],
        ActivitySeeder::CERTIFICATES => [
            'done' => [
                'No certificate expires within 30 days.',
                'One certificate renewed today.',
                'All certificates are valid.',
            ],
            'pending' => ['One certificate expires soon. Renewal requested.', 'Waiting for the new certificate.'],
        ],
        ActivitySeeder::TICKETS => [
            'done' => [
                'All new tickets answered.',
                'Three tickets closed, none older than 24 hours.',
                'Two tickets passed to the developers, the rest closed.',
            ],
            'pending' => ['One customer still has to answer.', 'Two tickets need help from the developers.'],
        ],
    ];

    /**
     * The rows to add. They are collected first and saved in one go, which is much faster.
     *
     * @var list<array<string, mixed>>
     */
    private array $rows = [];

    /**
     * Add two months of realistic history, so every page has something to show
     * on the first login. It is added only when there is no history at all.
     * If one step fails, nothing is kept.
     */
    public function run(): void
    {
        if (ActivityUpdate::exists()) {
            $this->command?->warn('Demo history skipped: there are already updates. Nothing was changed.');

            return;
        }

        DB::transaction(function () {
            $this->rows = [];

            $this->addEarlierDays();
            $this->addYesterday();
            $this->addToday();

            // The oldest comes first, as if it had really happened day by day.
            usort($this->rows, fn (array $a, array $b): int => $a['created_at'] <=> $b['created_at']);

            foreach (array_chunk($this->rows, 200) as $rows) {
                ActivityUpdate::insert($rows);
            }

            $this->addNotifications();
        });
    }

    /**
     * Normal working days, up to the day before yesterday. Most work is done at once. Sometimes it is
     * handed over to the next person or the next day, and now and then it is forgotten.
     */
    private function addEarlierDays(): void
    {
        $leftPending = [];

        for ($daysAgo = ActivitySeeder::DAYS_OF_HISTORY; $daysAgo >= 2; $daysAgo--) {
            // The two shifts change places every day.
            $shifts = $daysAgo % 2 === 0 ? ['ama', 'kofi'] : ['kofi', 'ama'];

            foreach (array_keys(self::REMARKS) as $position => $title) {
                // Esi is the only systems administrator, so she does that work in both shifts.
                [$morning, $afternoon] = in_array($title, ActivitySeeder::SYSTEMS_WORK, true) ? ['esi', 'esi'] : $shifts;
                $chance = $this->number("{$title} {$daysAgo}", 100);
                $time = CarbonImmutable::today()
                    ->subDays($daysAgo)
                    ->setTime(7, 40)
                    ->addMinutes($position * 17 + $chance % 12);

                $remark = $this->remark($title, 'done', $daysAgo);
                $problem = $this->remark($title, 'pending', $daysAgo);

                if (isset($leftPending[$title])) {
                    $this->add($title, $morning, ActivityStatus::Done, 'Finished what was left from yesterday. All good now.', $time);
                    unset($leftPending[$title]);
                } elseif ($chance < 4) {
                    continue; // forgotten that day
                } elseif ($chance < 16) {
                    $this->add($title, $morning, ActivityStatus::Pending, $problem, $time);
                    $opening = $morning === $afternoon ? 'Checked again. ' : 'Taken over from the morning shift. ';
                    $this->add($title, $afternoon, ActivityStatus::Done, $opening.$remark, $time->addHours(5));
                } elseif ($chance < 20 && $daysAgo > 2) {
                    $this->add($title, $afternoon, ActivityStatus::Pending, $problem, $time->addHours(7));
                    $leftPending[$title] = true;
                } else {
                    // The team lead helps out once in a while.
                    $person = match (true) {
                        $chance > 94 => 'admin',
                        $position % 3 === 2 => $afternoon,
                        default => $morning,
                    };
                    $when = $person === $afternoon ? $time->addHours(6) : $time;
                    $this->add($title, $person, ActivityStatus::Done, $remark, $when);
                }
            }
        }
    }

    /**
     * Yesterday tells a story: Ama left the error logs pending and Kofi finished them (a handover).
     * The gateway check was left pending for today. Nobody updated the transaction totals.
     */
    private function addYesterday(): void
    {
        $day = CarbonImmutable::yesterday();

        $this->add(ActivitySeeder::BACKUP, 'esi', ActivityStatus::Done, 'Backup finished at 02:10 with no errors.', $day->setTime(8, 45));
        $this->add(ActivitySeeder::SMS_COUNT, 'ama', ActivityStatus::Done, 'Counts matched: 48,210 in both places.', $day->setTime(9, 15));
        $this->add(ActivitySeeder::ERROR_LOGS, 'ama', ActivityStatus::Pending, 'Vendor is still sending the logs. Handing over to the afternoon shift.', $day->setTime(10, 30));
        $this->add(ActivitySeeder::ERROR_LOGS, 'kofi', ActivityStatus::Done, 'Logs received and reviewed. No critical errors.', $day->setTime(15, 40));
        $this->add(ActivitySeeder::GATEWAY, 'kofi', ActivityStatus::Pending, 'Some timeouts seen. Needs follow-up tomorrow.', $day->setTime(16, 20));
        $this->add(ActivitySeeder::PAYMENTS, 'ama', ActivityStatus::Done, 'All responses under 2 seconds.', $day->setTime(9, 35));
        $this->add(ActivitySeeder::JOBS, 'kofi', ActivityStatus::Done, 'One job failed and worked after a restart.', $day->setTime(8, 55));
        $this->add(ActivitySeeder::SERVERS, 'esi', ActivityStatus::Done, 'All servers are within the limits.', $day->setTime(10, 5));
        $this->add(ActivitySeeder::FAILED_SMS, 'kofi', ActivityStatus::Pending, 'Many failures on one network. Waiting for their answer.', $day->setTime(16, 45));
        $this->add(ActivitySeeder::PORTALS, 'ama', ActivityStatus::Done, 'All portals open and sign-in works.', $day->setTime(8, 20));
        $this->add(ActivitySeeder::CERTIFICATES, 'admin', ActivityStatus::Done, 'One certificate renewed today.', $day->setTime(14, 10));
        $this->add(ActivitySeeder::TICKETS, 'kofi', ActivityStatus::Done, 'Three tickets closed, none older than 24 hours.', $day->setTime(16, 30));
    }

    /**
     * Today is half finished, so there is something left to do. The failed SMS are still waiting since yesterday.
     */
    private function addToday(): void
    {
        $hoursAgo = fn (int $hours): CarbonImmutable => CarbonImmutable::now()->subHours($hours)->max(CarbonImmutable::today());

        $this->add(ActivitySeeder::SMS_COUNT, 'ama', ActivityStatus::Pending, 'Waiting for the log export to finish.', $hoursAgo(4));
        $this->add(ActivitySeeder::BACKUP, 'esi', ActivityStatus::Done, 'Backup finished at 02:05 with no errors.', $hoursAgo(4));
        $this->add(ActivitySeeder::PORTALS, 'ama', ActivityStatus::Done, 'All portals open and sign-in works.', $hoursAgo(3));
        $this->add(ActivitySeeder::JOBS, 'kofi', ActivityStatus::Done, 'All jobs finished on time.', $hoursAgo(3));
        $this->add(ActivitySeeder::GATEWAY, 'kofi', ActivityStatus::Done, 'Timeouts stopped after restarting the connector.', $hoursAgo(2));
        $this->add(ActivitySeeder::SERVERS, 'esi', ActivityStatus::Pending, 'One server has little space left. Cleaning up.', $hoursAgo(1));
    }

    /**
     * The news from yesterday and today, as if the app had sent it then. Yesterday's is already read.
     */
    private function addNotifications(): void
    {
        $updates = ActivityUpdate::with(['user', 'activity'])->where('work_date', '>=', today()->subDay()->toDateString())->orderBy('id')->get();

        foreach ($updates as $update) {
            Carbon::withTestNow($update->created_at, fn () => app(TellTheTeam::class)->aboutUpdate($update));
        }

        DatabaseNotification::where('created_at', '<', today())->update(['read_at' => now()]);
    }

    private function add(string $title, string $person, ActivityStatus $status, string $remark, CarbonImmutable $when): void
    {
        $this->rows[] = [
            'activity_id' => $this->idOf(Activity::class, 'title', $title),
            'user_id' => $this->idOf(User::class, 'email', "{$person}@example.com"),
            'work_date' => $when->toDateString(),
            'status' => $status->value,
            'remark' => $remark,
            'created_at' => $when->toDateTimeString(),
            'updated_at' => $when->toDateTimeString(),
        ];
    }

    /**
     * Find the id of an activity or a person once, and remember it.
     *
     * @param  class-string<Activity|User>  $model
     */
    private function idOf(string $model, string $column, string $value): int
    {
        return once(fn (): int => $model::where($column, $value)->firstOrFail()->id);
    }

    /**
     * One of the remarks for this activity.
     */
    private function remark(string $title, string $kind, int $daysAgo): string
    {
        $remarks = self::REMARKS[$title][$kind];
        $count = 41_000 + $this->number("count {$title} {$daysAgo}", 14_000);

        return str_replace('#', number_format($count), $remarks[$this->number("remark {$title} {$daysAgo}", count($remarks))]);
    }

    /**
     * A number from 0 up to the limit. It looks random, but the same text always gives the same number,
     * so the demo data is the same every time.
     */
    private function number(string $text, int $limit): int
    {
        return crc32($text) % $limit;
    }
}
