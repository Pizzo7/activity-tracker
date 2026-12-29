<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * One thing that someone did in the app, in plain words: a sign-in, a new password, or a change by an admin.
 * The updates of the daily work are not copied here. They have their own table, and the logs page shows both.
 *
 * @property int $id
 * @property int $user_id
 * @property string $area
 * @property string $description
 * @property CarbonInterface $created_at
 */
#[Fillable(['user_id', 'area', 'description'])]
class LogEntry extends Model
{
    // What a line can be about, with the words people see. "work" stands for the updates of the daily work.
    public const AREAS = [
        'work' => 'Work',
        'activities' => 'Activities',
        'staff' => 'Staff',
        'job titles' => 'Job titles',
        'accounts' => 'Accounts',
    ];

    // These rows are never edited, so there is no "updated at".
    public const UPDATED_AT = null;

    /**
     * Write down what someone did. Without a person, it is the one who is logged in.
     * Never put a password or a code in the description.
     */
    public static function record(string $area, string $description, ?User $person = null): void
    {
        self::create(['user_id' => $person->id ?? Auth::id(), 'area' => $area, 'description' => $description]);
    }

    /**
     * The person who did it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
