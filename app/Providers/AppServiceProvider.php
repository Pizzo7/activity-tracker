<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Settings for the whole app: who may do what, and how strict passwords and links are.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePermissions();
    }

    /**
     * Who is allowed to do what.
     */
    protected function configurePermissions(): void
    {
        // Only admins may add, edit or switch off activities.
        Gate::define('manage-activities', fn (User $user): bool => $user->isAdmin());

        // Only admins may add people or change their accounts.
        Gate::define('manage-staff', fn (User $user): bool => $user->isAdmin());

        // Only admins may see what other admins changed.
        Gate::define('see-change-log', fn (User $user): bool => $user->isAdmin());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Online, every link uses our own address from the settings, never the one written in the request.
        // Otherwise someone could make a password reset email point to their own site.
        if (! app()->environment('local', 'testing')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceHttps(str_starts_with(config('app.url'), 'https://'));
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
