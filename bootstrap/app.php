<?php
// Boots the app. Reached only through public/index.php.

require_once __DIR__ . '/../vendor/autoload.php';

// Route::get() and friends answer the request as soon as the matching route is registered.
require __DIR__ . '/../routes/web.php';
