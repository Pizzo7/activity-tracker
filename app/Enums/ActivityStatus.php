<?php

namespace App\Enums;

/**
 * The only two states an activity can be in on a given day.
 *
 * Using an enum (instead of loose text like "done" typed in many places)
 * means a typo such as "Donne" is impossible: PHP will refuse it.
 */
enum ActivityStatus: string
{
    case Pending = 'pending';
    case Done = 'done';

    /**
     * The friendly text shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Done => 'Done',
        };
    }
}
