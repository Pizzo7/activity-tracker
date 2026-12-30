<?php

namespace App\Actions;

use App\Models\ActivityUpdate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Writes a report as a CSV file, which opens in Excel.
 */
class WriteActivityCsv
{
    private const COLUMNS = [
        'Day', 'Updated at', 'Activity', 'Category', 'Status', 'Remark',
        'Name', 'Staff ID', 'Job title', 'Phone',
    ];

    // These three bytes tell Excel the file is UTF-8, so names with accents look right.
    private const UTF8_MARK = "\xEF\xBB\xBF";

    /**
     * Send the file straight to the browser, oldest update first.
     *
     * @param  Builder<ActivityUpdate>  $updates
     */
    public function handle(Builder $updates): void
    {
        $file = fopen('php://output', 'w');

        if ($file === false) {
            return;
        }

        fwrite($file, self::UTF8_MARK);
        $this->writeRow($file, self::COLUMNS);

        $updates->with(['activity.jobTitle', 'user.jobTitle'])->orderBy('work_date')->orderBy('id');

        // lazy() reads a few hundred rows at a time, so a big report does not fill the memory.
        foreach ($updates->lazy(500) as $update) {
            $this->writeRow($file, [
                $update->work_date->toDateString(),
                $update->created_at?->format('Y-m-d H:i') ?? '',
                $update->activity->title,
                $update->activity->jobTitle->name ?? 'Everyone',
                $update->status->label(),
                $update->remark ?? '',
                $update->user->name,
                $update->user->staff_id ?? '',
                $update->user->jobTitle->name ?? '',
                $update->user->phone ?? '',
            ]);
        }

        fclose($file);
    }

    /**
     * Write one line.
     *
     * Excel runs any cell that starts with = + - or @ as a formula. Someone could hide
     * a harmful formula in a remark, so we put a ' in front to make it plain text.
     *
     * @param  resource  $file
     * @param  list<string>  $cells
     */
    private function writeRow($file, array $cells): void
    {
        $safeCells = array_map(
            fn (string $cell): string => preg_match('/^[=+\-@\t\r]/', $cell) === 1 ? "'".$cell : $cell,
            $cells,
        );

        fputcsv($file, $safeCells, escape: '');
    }
}
