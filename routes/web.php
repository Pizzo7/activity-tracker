<?php

use App\Livewire\Activities\ManageActivities;
use App\Livewire\Activities\ShowActivity;
use App\Livewire\Auth\ChoosePassword;
use App\Livewire\ChangeLog;
use App\Livewire\DailyBoard;
use App\Livewire\Dashboard;
use App\Livewire\Notifications;
use App\Livewire\Reports\ActivityReport;
use App\Livewire\Staff\ManageJobTitles;
use App\Livewire\Staff\ManageStaff;
use Illuminate\Support\Facades\Route;

// No public home page: go to the dashboard. Guests are sent on to the login page.
Route::redirect('/', '/dashboard')->name('home');

// The only page that someone with a temporary password can open.
Route::livewire('choose-password', ChoosePassword::class)
    ->middleware('auth')
    ->name('password.choose');

Route::middleware(['auth', 'verified', 'own-password'])->group(function () {
    // The first page everyone sees after logging in: a summary of today and the last week.
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    // The shared list, where the work is updated and handed over.
    Route::livewire('board', DailyBoard::class)->name('board');

    // Search and download the history of updates.
    Route::livewire('reports', ActivityReport::class)->name('reports.index');

    // One activity with its whole history. People can open only the activities they may see.
    Route::livewire('activities/{activity}', ShowActivity::class)->whereNumber('activity')->name('activities.show');

    // What colleagues did. Everyone sees only their own notifications.
    Route::livewire('notifications', Notifications::class)->name('notifications.index');

    // Admins only (the permissions are defined in AppServiceProvider).
    Route::livewire('activities', ManageActivities::class)
        ->middleware('can:manage-activities')
        ->name('activities.index');

    Route::livewire('staff', ManageStaff::class)
        ->middleware('can:manage-staff')
        ->name('staff.index');

    Route::livewire('job-titles', ManageJobTitles::class)
        ->middleware('can:manage-staff')
        ->name('job-titles.index');

    Route::livewire('change-log', ChangeLog::class)
        ->middleware('can:see-change-log')
        ->name('change-log');
});

require __DIR__.'/settings.php';
