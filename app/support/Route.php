<?php

namespace app\support;

use app\controllers\ErrorController;
use app\Responses\View;

class Route
{
    protected static $routes = [
        'GET' => [],
        'POST' => [],
        'PUT' => [],
        'DELETE' => [],
    ];

    /** Middleware in force while routes are being registered, copied onto each route as it is added. */
    protected static $middleware = [];

    /** Middleware that belongs to each route: [method][path] => list. */
    protected static $routeMiddleware = [];

    public static function get(string $path, array $handler): void
    {
        self::add('GET', $path, $handler);
    }

    public static function post(string $path, array $handler): void
    {
        self::add('POST', $path, $handler);
    }

    public static function put(string $path, array $handler): void
    {
        self::add('PUT', $path, $handler);
    }

    public static function delete(string $path, array $handler): void
    {
        self::add('DELETE', $path, $handler);
    }

    private static function add(string $method, string $path, array $handler): void
    {
        self::$routes[$method][$path] = $handler;
        self::$routeMiddleware[$method][$path] = self::$middleware;
    }

    /** Routes registered inside the callback run behind the middleware; it is dropped again afterwards. */
    public static function middleware(string|object $middleware, callable $routes): void
    {
        $outer = self::$middleware;
        self::$middleware[] = $middleware;
        $routes();
        self::$middleware = $outer;
    }

    /** Called once, after all routes are registered: runs the route that matches the request, or answers 404. A crash answers 500. */
    public static function dispatch(): void
    {
        try {
            self::handle();
        } catch (\Throwable $e) {
            error_log((string) $e);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            self::abort((new ErrorController())->serverError());
        }
    }

    /** Sends an error page (JSON for a client that asks for JSON) and stops. */
    public static function abort(View $view): never
    {
        self::forwardViewToIndex($view, $_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
    }

    private static function handle(): void
    {
        $parsed_url = parse_url($_SERVER['REQUEST_URI']);
        $path = $parsed_url['path'];
        $query_params = isset($parsed_url['query']) ? self::parseQueryParams($parsed_url['query']) : [];

        $request_method = isset($_POST['_method']) ? strtoupper($_POST['_method']) : $_SERVER['REQUEST_METHOD'];

        if (!isset(self::$routes[$request_method])) {
            self::notFound();
            return;
        }

        foreach (self::$routes[$request_method] as $route => $handler) {
            if (!self::routeMatches($route, $path)) {
                continue;
            }

            self::runMiddleware(self::$routeMiddleware[$request_method][$route] ?? [], $path, $request_method);
            $params = self::extractRouteParams($route, $path);
            self::executeRoute($handler, $params, $query_params, $path, $request_method);
            return;
        }

        self::notFound();
    }

    private static function notFound(): void
    {
        self::abort((new ErrorController())->notFound());
    }

    private static function runMiddleware(array $stack, string $path, string $method): void
    {
        foreach ($stack as $middleware) {
            $instance = is_string($middleware) ? new $middleware() : $middleware;
            if (!$instance->handle($path, $method)) {
                exit();
            }
        }
    }

    protected static function routeMatches($route, $path)
    {
        $routeSegments = explode('/', trim($route, '/'));
        $pathSegments = explode('/', trim($path, '/'));

        if (count($routeSegments) !== count($pathSegments)) {
            return false;
        }

        foreach ($routeSegments as $index => $segment) {
            if ($segment !== $pathSegments[$index] && strpos($segment, '{') !== 0) {
                return false;
            }
        }

        return true;
    }

    protected static function executeRoute($handler, $params, $query_params, $request_uri, $request_method)
    {
        $controller = new $handler['controller']();

        if (!method_exists($controller, $handler['method'])) {
            self::showErrorPage(405);
            exit();
        }

        $data = null;
        if ($request_method === 'POST') {
            $data = $_POST;
        } elseif ($request_method === 'PUT') {
            parse_str(file_get_contents('php://input'), $data);
        }

        $query = $query_params ? [$query_params] : [];
        $arguments = $params
            ? ($data === null ? array_values($params) : [...array_values($params), $data, ...$query])
            : [...($data ? [$data] : []), ...$query];

        $viewResult = $controller->{$handler['method']}(...$arguments);

        if ($viewResult !== null) {
            self::forwardViewToIndex($viewResult, $request_uri, $request_method);
            exit();
        }
    }

    private static function showErrorPage($error)
    {
        $route_file = __DIR__ . "/../../views/frontend/views/{$error}.php";
        if (file_exists($route_file)) {
            require $route_file;
        } else {
            http_response_code($error);
        }
    }

    protected static function forwardViewToIndex($viewResult , $request_uri, $request_method)
    {
        // Controllers may return an array (sent as JSON), a View::json() response, or a View for a client that asks for JSON.
        if (is_array($viewResult)) {
            $viewResult = View::json($viewResult);
        }
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        if ($viewResult->isJson() || $wantsJson) {
            $viewResult->sendJson();
            exit();
        }

        $viewResult->send();
        exit();
    }
    protected static function extractRouteParams(string $route, string $path): array
    {
        $params = [];
        $routeSegments = explode('/', trim($route, '/'));
        $pathSegments = explode('/', trim($path, '/'));
        foreach ($routeSegments as $index => $segment) {
            if (strpos($segment, '{') === 0 && preg_match('/\{(\w+)(:.*?)?\}/', $segment, $matches)) {
                $paramName = $matches[1];
                if (isset($pathSegments[$index])) {
                    $params[$paramName] = $pathSegments[$index];
                }
            }
        }
        return $params;
    }

    protected static function parseQueryParams($query)
    {
        parse_str($query, $params);
        return $params;
    }
}
