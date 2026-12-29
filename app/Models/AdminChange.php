<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change that an admin made to an activity, a person or a job title.
 *
 * @property int $id
 * @property int $user_id
 * @property string $area
 * @property string $description
 * @property CarbonInterface $created_at
 */
#[Fillable(['user_id', 'area', 'description'])]
class AdminChange extends Model
{
    // What a change can be about, with the words people see.
    public const AREAS = ['activities' => 'Activities', 'staff' => 'Staff', 'job titles' => 'Job titles'];

    // These rows are never edited, so there is no "updated at".
    public const UPDATED_AT = null;

    /**
     * The admin who made the change.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
