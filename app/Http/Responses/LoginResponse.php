<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * After signing in, a person returns to the page they left, or opens the dashboard.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponse
{
    public function toResponse($request): RedirectResponse
    {
        $leftPage = $request->session()->pull('url.intended');

        return $leftPage !== null && $this->mayOpen($leftPage)
            ? redirect()->to($leftPage)
            : redirect()->route('dashboard');
    }

    /**
     * Is it one of our own pages, and may this person open it? Someone else may have used
     * this computer before, for example an admin who left the Staff page.
     */
    private function mayOpen(string $url): bool
    {
        if (! Str::startsWith($url, url('/').'/')) {
            return false;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (HttpException) {
            return false; // there is no such page
        }

        // Some pages carry a rule such as "can:manage-staff".
        return collect($route->gatherMiddleware())
            ->filter(fn (mixed $rule): bool => is_string($rule) && Str::startsWith($rule, 'can:'))
            ->every(fn (string $rule): bool => Gate::allows(Str::after($rule, 'can:')));
    }
}
