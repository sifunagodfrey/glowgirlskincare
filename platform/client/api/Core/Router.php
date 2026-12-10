<?php
/**
 * ---------------------------------------------------------------
 * Router.php – Isokoni API (Enhanced Version)
 * ---------------------------------------------------------------
 *
 * Features
 * - API version grouping
 * - Middleware support
 * - Dynamic route parameters
 * - Automatic dependency injection for controllers
 * - PDO injection if constructor expects parameters
 *
 */

declare(strict_types=1);

namespace Isokoni\Api\Core;

class Router
{
    private string $method;
    private string $path;
    private string $basePath;
    private array $config;

    private array $routes = [];
    private array $groupStack = [];

    public function __construct(
        string $method,
        string $path,
        string $basePath = '/api',
        array $config = []
    ) {
        $this->method   = strtoupper($method);
        $this->path     = $this->normalizePath($path);
        $this->basePath = rtrim($basePath, '/') ?: '/api';
        $this->config   = $config;

        if ($this->basePath !== '/' && str_starts_with($this->path, $this->basePath)) {
            $this->path = substr($this->path, strlen($this->basePath));
            if ($this->path === '') {
                $this->path = '/';
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GROUP SUPPORT
    |--------------------------------------------------------------------------
    */

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;

        $callback($this);

        array_pop($this->groupStack);
    }

    private function getGroupPrefix(): string
    {
        $prefix = '';

        foreach ($this->groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
        }

        return $this->normalizePath($prefix);
    }

    private function getGroupMiddlewares(): array
    {
        $middlewares = [];

        foreach ($this->groupStack as $group) {
            if (!empty($group['middleware'])) {
                $middlewares = array_merge($middlewares, (array)$group['middleware']);
            }
        }

        return $middlewares;
    }

    /*
    |--------------------------------------------------------------------------
    | ROUTE REGISTRATION
    |--------------------------------------------------------------------------
    */

    public function get(string $pattern, $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $pattern, $handler, $middlewares);
    }

    public function post(string $pattern, $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $pattern, $handler, $middlewares);
    }

    public function put(string $pattern, $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $pattern, $handler, $middlewares);
    }

    public function patch(string $pattern, $handler, array $middlewares = []): void
    {
        $this->addRoute('PATCH', $pattern, $handler, $middlewares);
    }

    public function delete(string $pattern, $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $pattern, $handler, $middlewares);
    }

    private function addRoute(string $method, string $pattern, $handler, array $middlewares = []): void
    {
        $groupPrefix = $this->getGroupPrefix();
        $groupMiddlewares = $this->getGroupMiddlewares();

        $pattern = $this->normalizePath($groupPrefix . '/' . trim($pattern, '/'));

        $regex = preg_replace(
            '#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#',
            '(?P<$1>[^/]+)',
            $pattern
        );

        $regex = '#^' . $regex . '$#';

        $this->routes[$method][] = [
            'pattern'     => $pattern,
            'regex'       => $regex,
            'handler'     => $handler,
            'middlewares' => array_merge($groupMiddlewares, $middlewares),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DISPATCH
    |--------------------------------------------------------------------------
    */

    public function dispatch()
    {
        $routesForMethod = $this->routes[$this->method] ?? [];

        foreach ($routesForMethod as $route) {

            if (preg_match($route['regex'], $this->path, $matches)) {

                $params = $this->extractParams($matches);

                $request = [
                    'method'  => $this->method,
                    'path'    => $this->path,
                    'params'  => $params,
                    'query'   => $_GET ?? [],
                    'body'    => $this->getRequestBody(),
                    'headers' => $this->getHeaders(),
                    'config'  => $this->config,
                ];

                $handler = $this->wrapWithMiddlewares($route['handler'], $route['middlewares']);

                return $this->invokeHandler($handler, $request);
            }
        }

        http_response_code(404);

        return [
            'success' => false,
            'message' => 'Endpoint not found',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    private function normalizePath(string $path): string
    {
        $path = trim($path);

        if ($path === '' || $path === '/') {
            return '/';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return rtrim($path, '/');
    }

    private function extractParams(array $matches): array
    {
        return array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
    }

    private function getRequestBody(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            return json_decode(file_get_contents('php://input') ?: '', true) ?? [];
        }

        return $_POST ?? [];
    }

    private function getHeaders(): array
    {
        return function_exists('getallheaders') ? getallheaders() : [];
    }

   private function wrapWithMiddlewares($handler, array $middlewares)
{
    // -------------------
    // Convert final handler into callable closure
    // -------------------
    $next = function (array $req) use ($handler) {
        return $this->invokeHandler($handler, $req);
    };

    // -------------------
    // Wrap middlewares around handler
    // -------------------
    foreach (array_reverse($middlewares) as $mw) {

        // Middleware passed as string: 'auth'
        if (is_string($mw)) {
            $mw = [\Isokoni\Api\Core\Middleware::class, $mw];
        }

        // Middleware passed as [ClassName::class, 'method']
        if (!is_callable($mw)) {
            throw new \Exception(
                'Invalid middleware: ' . print_r($mw, true)
            );
        }

        $previousNext = $next;

        $next = function (array $req) use ($mw, $previousNext) {
            return $mw($req, $previousNext);
        };
    }

    return $next;
}

    /*
    |--------------------------------------------------------------------------
    | CONTROLLER INVOCATION WITH DEPENDENCY INJECTION
    |--------------------------------------------------------------------------
    */

    private function invokeHandler($handler, array $request)
    {
        if (is_callable($handler)) {
            return $handler($request);
        }

        if (is_array($handler) && isset($handler[0], $handler[1])) {

            [$class, $method] = $handler;

            if (class_exists($class)) {

                $reflection = new \ReflectionClass($class);
                $constructor = $reflection->getConstructor();

                if ($constructor && $constructor->getNumberOfParameters() > 0) {
                    $controller = new $class($GLOBALS['pdo']);
                } else {
                    $controller = new $class();
                }

                return $controller->$method(
                    $request,
                    $request['params'] ?? []
                );
            }
        }

        http_response_code(500);

        return [
            'success' => false,
            'message' => 'Invalid route handler.',
        ];
    }
}