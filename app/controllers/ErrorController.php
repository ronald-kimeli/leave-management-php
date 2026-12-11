<?php

namespace app\controllers;

use app\Auth\Auth;
use app\Responses\View;

class ErrorController extends Controller
{
    public function notFound(): View
    {
        return $this->page(404, 'That page does not exist.', 'Page not found');
    }

    public function forbidden(): View
    {
        return $this->page(403, 'You do not have access to this page.', 'Access denied');
    }

    public function serverError(): View
    {
        return $this->page(500, 'Something went wrong. Please try again.', 'Something went wrong');
    }

    /** Signed-in users stay inside their dashboard; everyone else gets the public page. */
    private function page(int $code, string $text, string $title): View
    {
        $signedIn = Auth::check();

        return View::render('errors.page', ['code' => $code, 'text' => $text, 'home' => $signedIn ? Auth::home() : '/login'], $title, null, null, $code)
            ->withLayout($signedIn ? 'dashboard' : 'auth');
    }
}
