<?php

use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Database\Seeders\ActivitySeeder;
use Database\Seeders\ActivityUpdateSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->travelTo('2026-12-29 10:00:00');
});

// Every row of the three tables, exactly as stored. Two equal copies mean that nothing changed.
function everythingStored(): array
{
    return array_map(
        fn (string $table): array => DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all(),
        ['users' => 'users', 'activities' => 'activities', 'activity_updates' => 'activity_updates'],
    );
}

// A month later, someone deploys again and the seeder runs a second time.
function seedAgainLater(): void
{
    test()->travelTo('2027-01-29 10:00:00');
    test()->seed();
}

test('the first run fills an empty database with the demo data', function () {
    $this->seed();

    expect(User::count())->toBe(4)
        ->and(Activity::count())->toBe(12)
        ->and(ActivityUpdate::count())->toBeGreaterThan(700)
        ->and(User::firstWhere('email', 'admin@example.com')->isAdmin())->toBeTrue();
});

test('A: running it twice adds nothing and changes nothing', function () {
    $this->seed();
    $before = everythingStored();

    seedAgainLater();

    expect(everythingStored())->toBe($before);
});

test('B: a renamed activity keeps its new name, and the old one does not come back', function () {
    $this->seed();
    $activity = Activity::firstWhere('title', ActivitySeeder::ERROR_LOGS);
    $activity->update(['title' => 'Review all logs', 'description' => 'Changed by the admin.', 'is_active' => false]);

    seedAgainLater();

    expect(Activity::count())->toBe(12)
        ->and(Activity::where('title', ActivitySeeder::ERROR_LOGS)->exists())->toBeFalse()
        ->and($activity->refresh()->title)->toBe('Review all logs')
        ->and($activity->description)->toBe('Changed by the admin.')
        ->and($activity->is_active)->toBeFalse();
});

test('C: the date an activity starts from stays the same', function () {
    $this->seed();
    $activity = Activity::first();
    $activity->forceFill(['created_at' => '2026-11-05 08:00:00'])->save();

    seedAgainLater();

    expect($activity->refresh()->created_at->toDateTimeString())->toBe('2026-11-05 08:00:00');
});

test('D: a changed password stays the same', function () {
    $this->seed();
    $admin = User::firstWhere('email', 'admin@example.com');
    $admin->update(['password' => 'My-own-password-1']);

    seedAgainLater();

    expect(Hash::check('My-own-password-1', $admin->refresh()->password))->toBeTrue();
});

test('E: a person keeps their role, details and access, even after their email changes', function () {
    $this->seed();
    $ama = User::firstWhere('email', 'ama@example.com');
    $ama->forceFill([
        'name' => 'Ama Mensah', 'email' => 'ama@company.test', 'staff_id' => 'AS-0900', 'phone' => '020 111 2222',
        'job_title_id' => jobTitle('Team Lead'), 'role' => User::ROLE_ADMIN, 'is_active' => false,
    ])->save();
    $before = $ama->refresh()->getAttributes();

    seedAgainLater();

    expect(User::count())->toBe(4)
        ->and($ama->refresh()->getAttributes())->toBe($before);
});

test('F: updates and their history stay the same', function () {
    $this->seed();
    ActivityUpdate::create(['activity_id' => Activity::first()->id, 'user_id' => User::first()->id, 'work_date' => '2026-12-29', 'status' => 'pending', 'remark' => 'A real update.']);
    $before = everythingStored()['activity_updates'];

    seedAgainLater();

    expect(everythingStored()['activity_updates'])->toBe($before);
});

test('a database that is already in use is left alone, even when only part of it is filled', function (Closure $fill) {
    $fill();
    $before = everythingStored();

    $this->seed();

    expect(everythingStored())->toBe($before);
})->with([
    'only people' => fn () => User::factory()->create(),
    'only activities' => fn () => Activity::create(['title' => 'A real activity']),
    'people and activities' => function () {
        User::factory()->create();
        Activity::create(['title' => 'A real activity']);
    },
]);

test('each seeder is also safe when it is run by itself', function (string $seeder) {
    $this->seed();
    User::query()->update(['name' => 'Changed']);
    Activity::query()->update(['description' => 'Changed']);
    $before = everythingStored();

    $this->travelTo('2027-01-29 10:00:00');
    $this->seed($seeder);

    expect(everythingStored())->toBe($before);
})->with([UserSeeder::class, ActivitySeeder::class, ActivityUpdateSeeder::class]);

test('it says why it was skipped', function (string $seeder, string $reason) {
    $this->seed();

    $this->artisan('db:seed', ['--class' => $seeder])
        ->expectsOutputToContain($reason)
        ->doesntExpectOutputToContain('Password#2026')
        ->assertSuccessful();
})->with([
    [DatabaseSeeder::class, 'Demo data skipped: this database already has people or activities. Nothing was changed.'],
    [UserSeeder::class, 'Demo accounts skipped: there are already people. Nothing was changed.'],
    [ActivitySeeder::class, 'Demo activities skipped: there are already activities. Nothing was changed.'],
    [ActivityUpdateSeeder::class, 'Demo history skipped: there are already updates. Nothing was changed.'],
]);

test('a failure halfway leaves nothing behind, and it can be run again', function (string $seeder, string $table, array $first) {
    $this->seed($first);
    $before = everythingStored();

    // Let two rows into the table, then fail on the third.
    $inserts = 0;
    $failing = true;
    DB::beforeExecuting(function (string $sql) use ($table, &$inserts, &$failing) {
        if ($failing && preg_match("/^insert into .{$table}\\W/", $sql) === 1 && ++$inserts === 3) {
            throw new RuntimeException('Simulated failure.');
        }
    });

    expect(fn () => $this->seed($seeder))->toThrow(RuntimeException::class, 'Simulated failure.')
        ->and($inserts)->toBe(3)
        ->and(everythingStored())->toBe($before);

    $failing = false;
    $this->seed($seeder);

    expect(DB::table($table)->count())->toBeGreaterThanOrEqual(3);
})->with([
    'everything' => [DatabaseSeeder::class, 'activity_updates', []],
    'people only' => [UserSeeder::class, 'users', []],
    'activities only' => [ActivitySeeder::class, 'activities', []],
    'history only' => [ActivityUpdateSeeder::class, 'activity_updates', [UserSeeder::class, ActivitySeeder::class]],
]);

test('only a computer used for building or testing may use the public password', function (string $environment) {
    $this->app->detectEnvironment(fn () => $environment);
    config(['demo.password' => null]);

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(Hash::check('Password#2026', User::firstWhere('email', 'admin@example.com')->password))->toBeTrue();
})->with(['local', 'testing']);

test('everywhere else a missing, public or weak password stops it, without showing the password', function (string $environment, ?string $password) {
    $this->app->detectEnvironment(fn () => $environment);
    config(['demo.password' => $password]);

    try {
        $this->artisan('db:seed', ['--force' => true])->run();
        $message = 'It was not stopped.';
    } catch (RuntimeException $exception) {
        $message = $exception->getMessage();
    }

    expect($message)->toBe('Demo accounts need a private DEMO_PASSWORD here: at least 12 characters, with capital and small letters, a number and a symbol. The password from the README is not allowed.')
        ->and(User::count())->toBe(0)
        ->and(Activity::count())->toBe(0);
})->with(['production', 'Production', 'staging', 'Local'])->with([
    'missing' => null,
    'empty' => '',
    'public' => 'Password#2026',
    'public with a space' => ' Password#2026',
    'public in small letters' => 'password#2026',
    'public with more added' => 'Password#2026!',
    'too short' => 'Aa1#aa',
    'no capital letter' => 'only-for-reviewers-7',
    'no number' => 'Only-for-reviewers',
    'no symbol' => 'OnlyForReviewers77',
]);

test('a strong private password is used for the demo accounts on the live site', function () {
    $this->app->detectEnvironment(fn () => 'production');
    config(['demo.password' => 'Only-for-reviewers-7']);

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(4)
        ->and(User::all()->every(fn (User $user): bool => Hash::check('Only-for-reviewers-7', $user->password)))->toBeTrue();
});
