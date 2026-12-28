<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs a person out as soon as an admin switches off their account,
 * even if they were already logged in.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // A page that is already open asks the person to reload instead.
            abort_if($request->hasHeader('X-Livewire'), 419);

            return redirect()->route('login')->withErrors([
                'email' => 'This account is switched off. Ask an admin for help.',
            ]);
        }

        return $next($request);
    }
}
