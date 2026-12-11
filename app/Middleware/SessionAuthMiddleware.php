<?php

namespace app\Middleware;

use app\Auth\Auth;
use app\Responses\View;

final class SessionAuthMiddleware
{
    public function handle(string $path, string $method = 'GET'): bool
    {
        Auth::start();

        if (!Auth::check()) {
            View::redirect('/login', 'Unauthenticated! Please log in!', 'error');
        }
        if (Auth::idleFor() > Auth::IDLE_TIMEOUT) {
            Auth::logout();
            View::redirect('/login', 'Session expired! Please log in again.', 'error');
        }
        Auth::touch();

        $area = preg_match('#^/(admin|employee)(/|$)#', $path, $m) ? $m[1] : null;

        if ($area === 'admin' && Auth::role() !== 'admin') {
            http_response_code(403);
            exit('Forbidden');
        }
        if ($area && $area !== Auth::role()) {
            View::redirect(Auth::home(), 'Already logged in', 'warning');
        }

        return true;
    }
}
