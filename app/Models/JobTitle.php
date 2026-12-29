<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A job in the organisation, such as "Applications Support Analyst". It only says what someone does.
 * What they may do in the app is their role (see User::ROLES).
 *
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
class JobTitle extends Model
{
    /**
     * Everyone with this title.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The daily work of the people with this title.
     *
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }
}
