<?php
// The only PHP file the web server executes. Everything else (app/, routes/, views/, src/, vendor/) lives outside public/.
//
// Development:  php -S localhost:8088 -t public public/index.php
// Production:   point the document root at public/ (see README).

if (PHP_SAPI === 'cli-server') {
    // PHP's built-in server hands every request to this script; let it serve real static files itself.
    $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
    $file = realpath(__DIR__ . $path);

    if ($file !== false && is_file($file)
        && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)
        && !str_starts_with(basename($file), '.')
        && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
        return false;
    }
}

require dirname(__DIR__) . '/bootstrap/app.php';

// Route::get() and friends answer the request as soon as the matching route is registered.
require dirname(__DIR__) . '/routes/web.php';
