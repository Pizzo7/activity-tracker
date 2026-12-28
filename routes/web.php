<?php

use App\Livewire\Activities\ManageActivities;
use App\Livewire\DailyBoard;
use App\Livewire\Reports\ActivityReport;
use Illuminate\Support\Facades\Route;

// No public home page: go to the dashboard. Guests are sent on to the login page.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // The daily board is the first page everyone sees after logging in.
    Route::livewire('dashboard', DailyBoard::class)->name('dashboard');

    // Search and download the history of updates.
    Route::livewire('reports', ActivityReport::class)->name('reports.index');

    // Admins only (the permission is defined in AppServiceProvider).
    Route::livewire('activities', ManageActivities::class)
        ->middleware('can:manage-activities')
        ->name('activities.index');
});

require __DIR__.'/settings.php';
