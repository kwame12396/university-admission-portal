<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{method: string, regex: string, handler: array{class-string, string}, roles: list<string>|null}> */
    private array $routes = [];

    /**
     * @param array{class-string, string} $handler
     * @param list<string>|null $roles null means public, an empty list means any signed-in user
     */
    public function add(string $method, string $path, array $handler, ?array $roles): void
    {
        $regex = '#^' . preg_replace('/\{([a-z]+)\}/', '(?P<$1>[1-9][0-9]{0,8})', $path) . '$#D';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'roles' => $roles];
    }

    /** @return array{handler: array{class-string, string}, roles: list<string>|null, params: list<int>} */
    public function match(string $method, string $path): array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $pathExists = false;
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $found) !== 1) {
                continue;
            }
            $pathExists = true;
            if ($route['method'] === $method) {
                $params = array_filter($found, is_string(...), ARRAY_FILTER_USE_KEY);

                return ['handler' => $route['handler'], 'roles' => $route['roles'], 'params' => array_map(intval(...), array_values($params))];
            }
        }

        throw $pathExists ? new HttpException(405, 'That action is not available here.') : HttpException::notFound();
    }
}
