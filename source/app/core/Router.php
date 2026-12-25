<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Clean HTTP Router supporting GET/POST, path params ({id}), and middleware arrays.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, params: string[], handler: callable|array, middleware: array}> */
    private array $routes = [];
    /** @var callable|null */
    private $notFoundHandler = null;

    public function get(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function setNotFound(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    private function add(string $method, string $pattern, callable|array $handler, array $middleware): void
    {
        $normalized = $this->normalizePath($pattern);
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $params[] = $m[1];
            return '([^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => $normalized,
            'regex'      => '#^' . $regex . '$#',
            'params'     => $params,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalizePath(parse_url($uri, PHP_URL_PATH) ?: '/');
        $httpMethod = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $httpMethod) {
                continue;
            }
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            array_shift($matches);
            $routeParams = [];
            foreach ($route['params'] as $i => $name) {
                $routeParams[$name] = urldecode($matches[$i] ?? '');
            }

            foreach ($route['middleware'] as $mw) {
                if (is_callable($mw)) {
                    $result = $mw();
                    if ($result === false) {
                        return;
                    }
                }
            }

            $handler = $route['handler'];
            if (is_array($handler) && is_string($handler[0])) {
                $class = $handler[0];
                $action = $handler[1];
                $controller = new $class();
                $controller->$action(...array_values($routeParams));
                return;
            }

            $handler(...array_values($routeParams));
            return;
        }

        if (is_callable($this->notFoundHandler)) {
            ($this->notFoundHandler)();
            return;
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '/' ? '/' : rtrim($trimmed, '/');
    }
}
