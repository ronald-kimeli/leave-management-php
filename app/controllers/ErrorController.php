<?php

namespace app\controllers;

use app\Auth\Auth;
use app\Responses\View;

class ErrorController extends Controller
{
    /** Signed-in users stay inside their dashboard; everyone else gets the public page. */
    public function notFound(): View
    {
        $signedIn = Auth::check();

        return View::render('errors.404', ['home' => $signedIn ? Auth::home() : '/'], 'Page not found', null, null, 404)
            ->withLayout($signedIn ? 'dashboard' : 'auth');
    }
}
