<?php

namespace App\Concerns;

use Flux\Flux;

/**
 * For every page that saves something: the green message in the corner.
 * The heading says what happened, and the text says to what.
 */
trait ShowsSuccess
{
    protected function showSuccess(string $heading, string $text): void
    {
        Flux::toast(variant: 'success', heading: $heading, text: $text);
    }
}
