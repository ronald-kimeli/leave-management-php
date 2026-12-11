<?php

namespace app\Middleware;

use app\Auth\Auth;
use app\controllers\ErrorController;
use app\Responses\View;
use app\support\Route;

final class SessionAuthMiddleware
{
    public function handle(string $path, string $method = 'GET'): bool
    {
        Auth::start();

        if (!Auth::check()) {
            View::redirect('/login', 'Unauthenticated! Please log in!', 'error');
        }
        if (!Auth::remembered() && Auth::idleFor() > Auth::IDLE_TIMEOUT) {
            Auth::logout();
            View::redirect('/login', 'Session expired! Please log in again.', 'error');
        }
        Auth::touch();

        $area = preg_match('#^/(admin|employee)(/|$)#', $path, $m) ? $m[1] : null;

        if ($area && $area !== Auth::role()) {
            Route::abort((new ErrorController())->forbidden());
        }

        return true;
    }
}
