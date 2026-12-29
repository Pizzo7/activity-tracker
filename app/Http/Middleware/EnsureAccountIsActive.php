<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs a person out as soon as an admin switches off their account, even if they were already
 * logged in. A temporary password that is too old does not let anyone in either.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $problem = match (true) {
            $user?->is_active === false => 'This account is switched off. Ask an admin for help.',
            $user?->temporary_password_until?->isPast() === true => 'This temporary password is too old. '
                .'Click "Forgot Password?" or ask an admin for a new one.',
            default => null,
        };

        if ($problem !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // A page that is already open asks the person to reload instead.
            abort_if($request->hasHeader('X-Livewire'), 419);

            return redirect()->route('login')->withErrors([
                'email' => $problem,
            ]);
        }

        return $next($request);
    }
}
