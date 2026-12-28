<?php

namespace App\Concerns;

use Carbon\CarbonImmutable;

/**
 * Shared by every page that reads a date typed by a person or taken from the page address.
 */
trait ChecksDates
{
    /**
     * Is this text a real calendar date, written like "2026-12-29"?
     */
    protected function isRealDate(string $date): bool
    {
        return CarbonImmutable::canBeCreatedFromFormat($date, 'Y-m-d')
            // "2026-02-31" would quietly become 3 March, so check it stays the same.
            && CarbonImmutable::parse($date)->toDateString() === $date;
    }
}
