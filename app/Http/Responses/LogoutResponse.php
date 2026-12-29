<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

/**
 * After logging out, remember the page the person was on. LoginResponse brings them back to it.
 */
class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        $request->session()->put('url.intended', url()->previous(route('dashboard')));

        return redirect()->route('login');
    }
}
