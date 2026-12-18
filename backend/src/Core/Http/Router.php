<?php
declare(strict_types=1);

namespace App\Core\Http;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        // Only {id} is dynamic. Escape the rest of the path as literal text.
        $pattern = str_replace(preg_quote('{id}', '~'), '([1-9][0-9]*)', preg_quote($path, '~'));
        $this->routes['~^' . $pattern . '$~D'][$method] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes as $pattern => $handlers) {
            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            if (!isset($handlers[$method])) {
                header('Allow: ' . implode(', ', array_keys($handlers)));
                JsonResponse::error(405, 'روش درخواست مجاز نیست.');
                return;
            }

            $handlers[$method](...array_slice($matches, 1));
            return;
        }

        JsonResponse::error(404, 'مسیر پیدا نشد.');
    }
}
