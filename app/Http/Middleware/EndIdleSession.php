<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Some pages refresh themselves every 30 seconds. Without this, a forgotten page would stay
 * logged in for ever. Only real use counts, so the session ends after the normal time.
 */
class EndIdleSession
{
    // What pages do by themselves, without anybody touching them.
    private const AUTOMATIC = ['refreshBoard', 'refreshDashboard', 'refreshBell', '__dispatch'];

    private const LAST_USED = 'last_used_at';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $session = $request->session();
        $lastUsed = $session->get(self::LAST_USED, now()->timestamp);

        if (now()->timestamp - $lastUsed > config('session.lifetime') * 60) {
            $session->invalidate();
            $session->regenerateToken();

            // A page that is already open asks the person to reload instead.
            abort_if($request->hasHeader('X-Livewire'), 419);

            return redirect()->guest(route('login'));
        }

        if (! $this->isAutomatic($request)) {
            $session->put(self::LAST_USED, now()->timestamp);
        } elseif (! $session->has(self::LAST_USED)) {
            $session->put(self::LAST_USED, $lastUsed);
        }

        return $next($request);
    }

    /**
     * Did the page send this request by itself? Then nobody typed or clicked anything:
     * no box was changed, and every action in it is on the list above.
     */
    private function isAutomatic(Request $request): bool
    {
        if (! $request->hasHeader('X-Livewire')) {
            return false;
        }

        $components = $request->collect('components');

        return $components->pluck('updates')->every(fn (mixed $updates): bool => empty($updates))
            && $components->pluck('calls')->collapse()->pluck('method')->diff(self::AUTOMATIC)->isEmpty();
    }
}
