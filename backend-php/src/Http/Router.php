<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Minimal method + path router. Path parameters use {name} placeholders.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable}> */
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $pattern = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/')) . '/?$#';
        $this->routes[] = ['method' => strtoupper($method), 'pattern' => $pattern, 'handler' => $handler];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $request->path, $m) !== 1) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($m, static fn ($k): bool => is_string($k), ARRAY_FILTER_USE_KEY);
            $response = ($route['handler'])($request, $params);
            if (!$response instanceof Response) {
                throw new \LogicException('Route handler must return a Response');
            }

            return $response;
        }
        if ($allowed !== []) {
            return Response::error('Method not allowed', 405, ['allowed' => array_values(array_unique($allowed))]);
        }

        return Response::error('Not found', 404, ['path' => $request->path]);
    }
}
