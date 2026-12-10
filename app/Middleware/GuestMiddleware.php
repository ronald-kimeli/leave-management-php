<?php

namespace app\Middleware;

use app\Auth\Auth;
use app\Responses\View;

/** Sign-in and sign-up pages: someone already signed in is sent to their dashboard. */
final class GuestMiddleware
{
    public function handle(string $path, string $method = 'GET'): bool
    {
        Auth::start();

        if (Auth::check()) {
            View::redirect(Auth::home(), 'Logged in as ' . Auth::role(), 'info');
        }

        return true;
    }
}
