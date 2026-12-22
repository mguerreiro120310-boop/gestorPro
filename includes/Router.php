<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: array|callable, middlewares: array}> */
    private array $routes = [];

    public function get(string $pattern, array|callable $handler, array $middlewares = []): void
    {
        $this->add('GET', $pattern, $handler, $middlewares);
    }

    public function post(string $pattern, array|callable $handler, array $middlewares = []): void
    {
        $this->add('POST', $pattern, $handler, $middlewares);
    }

    private function add(string $method, string $pattern, array|callable $handler, array $middlewares): void
    {
        $normalized = $pattern !== '/' ? rtrim($pattern, '/') : '/';
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method' => $method,
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(Request $request, ?string $pathOverride = null): Response
    {
        $method = $request->method();
        $path = $pathOverride ?? $request->path();
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = urldecode($v);
                    }
                }

                $coreHandler = function (Request $req) use ($route, $params): Response {
                    $handler = $route['handler'];
                    if (is_array($handler)) {
                        [$class, $action] = $handler;
                        $controller = new $class();
                        return $controller->{$action}($req, $params);
                    }
                    return $handler($req, $params);
                };

                $pipeline = array_reduce(
                    array_reverse($route['middlewares']),
                    function (callable $next, string $middlewareClass): callable {
                        return function (Request $req) use ($middlewareClass, $next): Response {
                            $mw = new $middlewareClass();
                            return $mw->handle($req, $next);
                        };
                    },
                    $coreHandler
                );

                return $pipeline($request);
            }
        }

        return View::render('erro_404', ['title' => 'Página não encontrada'], 'layout_publico', 404);
    }
}
