<?php

use App\Livewire\Staff\ManageJobTitles;
use App\Livewire\Staff\ManageStaff;
use App\Models\Activity;
use App\Models\AdminChange;
use App\Models\JobTitle;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Kwame Boateng', 'staff_id' => 'AS-0001', 'job_title_id' => jobTitle('Team Lead')]);
});

test('an admin can add, rename and remove a job title', function () {
    $window = Livewire::actingAs($this->admin)->test(ManageJobTitles::class);

    $window->set('name', ' Database Administrator ')->call('save')->assertHasNoErrors()->assertDispatched('job-titles-changed');
    $window->set('name', 'Database Administrator')->call('save')->assertHasErrors(['name' => 'unique']);
    $window->set('name', '  ')->call('save')->assertHasErrors(['name' => 'required']);

    // Everyone with the title gets the new name.
    $window->call('edit', jobTitle('Team Lead'))->set('name', 'Support Team Lead')->call('save')->assertHasNoErrors();
    expect($this->admin->refresh()->jobTitle->name)->toBe('Support Team Lead');

    $window->call('delete', jobTitle('Database Administrator'));

    expect(JobTitle::pluck('name')->all())->toBe(['Support Team Lead'])
        ->and(AdminChange::orderBy('id')->pluck('description')->all())->toBe([
            'Added the job title "Database Administrator"',
            'Renamed the job title "Team Lead" to "Support Team Lead"',
            'Removed the job title "Database Administrator"',
        ]);
});

test('a job title that someone has cannot be removed', function () {
    Livewire::actingAs($this->admin)->test(ManageJobTitles::class)->call('delete', jobTitle('Team Lead'))->assertForbidden();

    expect(JobTitle::count())->toBe(1);
});

test('support staff cannot change the job titles', function () {
    Livewire::actingAs(User::factory()->create())->test(ManageJobTitles::class)->assertForbidden();
});

test('a person needs a job title from the list', function () {
    Livewire::actingAs($this->admin)->test(ManageStaff::class)
        ->call('create')
        ->call('save')->assertHasErrors(['jobTitleId' => 'required'])
        ->set('jobTitleId', 999)
        ->call('save')->assertHasErrors(['jobTitleId' => 'exists']);
});

test('people can be searched and filtered', function () {
    User::factory()->create(['name' => 'Ama Owusu', 'staff_id' => 'AS-0002', 'email' => 'ama@company.test', 'job_title_id' => jobTitle('Analyst')]);
    User::factory()->create(['name' => 'Kofi Mensah', 'staff_id' => 'AS-0003', 'email' => 'kofi@company.test', 'job_title_id' => jobTitle('Analyst'), 'is_active' => false]);

    $page = Livewire::actingAs($this->admin)->test(ManageStaff::class);
    $names = fn (): array => $page->instance()->people()->pluck('name')->all();

    // Those who can log in come first.
    expect($names())->toBe(['Ama Owusu', 'Kwame Boateng', 'Kofi Mensah']);

    foreach (['owusu' => ['Ama Owusu'], 'AS-0003' => ['Kofi Mensah'], 'kofi@' => ['Kofi Mensah'], 'nobody' => []] as $words => $found) {
        $page->set('search', $words);
        expect($names())->toBe($found);
    }

    $page->assertSee('Nobody matches this search.')->call('clearFilters')->set('withJobTitle', (string) jobTitle('Analyst'));
    expect($names())->toBe(['Ama Owusu', 'Kofi Mensah']);
    $page->assertSee('2 of 3');

    $page->call('clearFilters')->set('withRole', User::ROLE_ADMIN);
    expect($names())->toBe(['Kwame Boateng']);
});

test('a staff ID can be corrected until the person has made an update', function () {
    $ama = User::factory()->create(['staff_id' => 'AS-0002', 'phone' => '020', 'job_title_id' => jobTitle('Analyst')]);
    $changeId = fn (string $id) => Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('edit', $ama->id)->set('staffId', $id)->call('save');

    $changeId('AS-0020');
    expect($ama->refresh()->staff_id)->toBe('AS-0020');

    $activity = Activity::create(['title' => 'Check backup']);
    $ama->activityUpdates()->create(['activity_id' => $activity->id, 'work_date' => today(), 'status' => 'done']);

    $changeId('AS-0099')->assertHasNoErrors();
    expect($ama->refresh()->staff_id)->toBe('AS-0020');
});
