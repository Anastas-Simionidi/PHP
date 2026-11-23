<?php
declare(strict_types=1);

namespace App\Routing;

use App\Http\Response;
use Closure;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    public function get(string $pattern, Closure $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, Closure $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, Closure $handler): void
    {
        $this->routes[] = new Route(strtoupper($method), $pattern, $handler);
    }

    public function dispatch(string $method, string $path): Response
    {
        $method = strtoupper($method);
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $parameters = $route->matchPath($path);
            if ($parameters !== null) {
                if ($route->method === $method) {
                    return ($route->handler)(...$parameters);
                }
                $allowedMethods[] = $route->method;
            }
        }

        if ($allowedMethods !== []) {
            $allow = implode(', ', array_unique($allowedMethods));
            return Response::html('Метод не разрешён (405)', 405, ['Allow' => $allow]);
        }

        return Response::html('Страница не найдена (404)', 404);
    }
}
