<?php
declare(strict_types=1);
namespace Pazardayiz\Http;
use Closure;
use LogicException;
final class Router
{
    private array $routes = [];
    public function register(string $method, string $path, Closure $handler): void
    {
        if (!preg_match('/\A[A-Z]+\z/D', $method) || !preg_match('~\A/(?:[a-z0-9-]+/)*[a-z0-9-]*\z~D', $path) || isset($this->routes[$path][$method])) {
            throw new LogicException('Invalid or duplicate route');
        }
        $this->routes[$path][$method] = $handler;
    }
    public function dispatch(string $method, string $uri): Response
    {
        $path = explode('?', $uri, 2)[0];
        if (!isset($this->routes[$path])) { return new Response(404, ['error'=>'not_found']); }
        if (!isset($this->routes[$path][$method])) {
            return new Response(405, ['error'=>'method_not_allowed'], ['Allow'=>implode(', ', array_keys($this->routes[$path]))]);
        }
        return ($this->routes[$path][$method])();
    }
}
