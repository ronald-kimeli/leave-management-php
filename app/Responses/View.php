<?php

namespace app\Responses;

class View
{
    private $viewPath;
    private $viewData;
    private $headerTitle;
    private $message;
    private $messageCode;
    private $statusCode;
    private $isJson = false;
    private $layout = null;

    /** Layout used for each view directory unless the controller picks another with withLayout(). */
    private const DEFAULT_LAYOUTS = ['admin' => 'dashboard', 'employee' => 'dashboard', 'frontend' => 'landing'];

    /** @var array<string, mixed> data every view may read (a callable is resolved on first use) */
    private static $shared = [];

    public function __construct($viewPath, $viewData,$headerTitle = null, $message = null, $messageCode = null, $statusCode = 200)
    {
        $pathData = $this->getDirViewPath($viewPath);
        $this->viewPath = $pathData;
        $this->viewData = (object) $viewData;
        $this->headerTitle = $headerTitle;
        $this->message = $message;
        $this->messageCode = $messageCode;
        $this->statusCode = $statusCode;
    }

    /** Pick the layout in views/layouts/ this response is rendered in (default: by view directory). */
    public function withLayout(string $layout): static
    {
        $this->layout = $layout;
        return $this;
    }

    public function getLayout(): string
    {
        return $this->layout ?? self::DEFAULT_LAYOUTS[$this->viewPath->dir];
    }

    /** Make a value (or a callable that builds it when first needed) available to the layout and its partials. */
    public static function share(string $key, $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shared(string $key)
    {
        if (is_callable(self::$shared[$key] ?? null)) {
            self::$shared[$key] = (self::$shared[$key])();
        }
        return self::$shared[$key] ?? null;
    }

    /** Render the page into its layout and send it. */
    public function send(): void
    {
        $viewResult = $this;
        $data = $this->viewData;
        $Title = (string) $this->headerTitle;
        $description = $Title;
        $shell = self::shared('shell');

        // AlertMessage::display() reads the flash message from the session
        $_SESSION['message'] = $this->message;
        $_SESSION['message_code'] = $this->messageCode;

        $views = __DIR__ . '/../../views';
        $page = "$views/{$this->viewPath->dir}/{$this->viewPath->viewPath}.php";
        if (!is_file($page)) {
            http_response_code(404);
            $page = $this->getLayout() === 'dashboard' ? "$views/errors/404-dashboard.php" : "$views/errors/404.php";
        }

        ob_start();
        require $page;
        $content = ob_get_clean();

        require "$views/layouts/{$this->getLayout()}.php";
    }

    public function getviewPath()
    {
        return $this->viewPath;
    }

    private function getDirViewPath($dynamicString)
    {
        $parts = explode('.', $dynamicString);
        $dir = array_shift($parts); 
        $viewPath = implode('/', $parts);

        return (object) [
            'dir' => $dir,
            'viewPath' => $viewPath
        ];
    }

    public function getViewData()
    {
        return $this->viewData;
    }

    public function getHeaderTitle()
    {
        return $this->headerTitle;
    }
    public function getMessage()
    {
        return $this->message;
    }

    public function getMessageCode()
    {
        return $this->messageCode;
    }

    public function getStatusCode()
    {
        return $this->statusCode;
    }

    public static function render($viewPath, $viewData = [],$headerTitle = null, $message = null,  $messageCode = null, $statusCode = 200)
    {
        return new self($viewPath, $viewData, $headerTitle,$message,  $messageCode, $statusCode);
    }

    // JSON response: $data is encoded as-is, no layout is rendered.
    public static function json($data, $statusCode = 200)
    {
        $response = new self('json.data', $data, null, null, null, $statusCode);
        $response->viewData = $data;
        $response->isJson = true;
        return $response;
    }

    public function isJson(): bool
    {
        return $this->isJson;
    }

    // Writes the JSON body and headers.
    public function sendJson(): void
    {
        http_response_code($this->statusCode);
        header('Content-Type: application/json');
        echo json_encode($this->isJson ? $this->viewData : [
            'data' => $this->viewData,
            'message' => $this->message,
            'message_code' => $this->messageCode,
        ]);
    }

    public static function redirect($url, $message = null, $messageCode = null, $statusCode = 302)
    {
        // Ensure that we don't redirect to the same URL to avoid infinite loop
        // if ($_SERVER['REQUEST_URI'] === $url) {
        //     throw new \Exception('Infinite loop detected.');
        // }

        // Check if the URL is relative
        if (strpos($url, '://') === false && substr($url, 0, 1) !== '/') {
            // If it's not absolute, construct the absolute URL
            $redirectUrl = rtrim($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']), '/') . '/' . ltrim($url, '/');
        } else {
            $redirectUrl = $url;
        }

        $_SESSION['message'] = $message;
        $_SESSION['message_code'] = $messageCode;
        header("Location: $redirectUrl", true, $statusCode);
        exit();
    }

    /** Send a finished HTML page that has no dashboard around it (a printout) and stop. */
    public static function standalone(string $template, array $data = []): never
    {
        extract($data);
        require __DIR__ . '/../../views/' . str_replace('.', '/', $template) . '.php';
        exit;
    }
}
