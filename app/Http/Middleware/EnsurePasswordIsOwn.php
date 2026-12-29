<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Someone with a temporary password must choose their own before they can open any page.
 */
class EnsurePasswordIsOwn
{
    public function handle(Request $request, Closure $next): Response
    {
        // guest() remembers the page they wanted, so they go there afterwards.
        return $request->user()?->hasTemporaryPassword()
            ? redirect()->guest(route('password.choose'))
            : $next($request);
    }
}
