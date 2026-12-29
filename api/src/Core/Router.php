<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    /** @var array<string, list<array{pattern:string, handler:callable, middlewares:array}>> */
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->add('GET', $path, $handler, $middlewares);
    }
    public function post(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->add('POST', $path, $handler, $middlewares);
    }
    public function put(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->add('PUT', $path, $handler, $middlewares);
    }
    public function delete(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->add('DELETE', $path, $handler, $middlewares);
    }

    private function add(string $method, string $path, callable|array $handler, array $middlewares): void
    {
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[$method][] = ['pattern' => $pattern, 'handler' => $handler, 'middlewares' => $middlewares];
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes[$request->method] ?? [] as $route) {
            if (!preg_match($route['pattern'], $request->path, $matches)) continue;
            foreach ($route['middlewares'] as $mw) {
                $m = new $mw();
                $m->handle();
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $method] = $handler;
                $controller = new $class();
                $controller->$method($request, $params);
            } else {
                $handler($request, $params);
            }
            return;
        }
        Response::json(['error' => 'Not found'], 404);
    }
}