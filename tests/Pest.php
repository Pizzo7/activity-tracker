<?php

use App\Models\JobTitle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * Every test starts with an empty database, so one test can never change the result of another.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * The id of a job title. It is added when it is not there yet.
 */
function jobTitle(string $name): int
{
    return JobTitle::firstOrCreate(['name' => $name])->id;
}
