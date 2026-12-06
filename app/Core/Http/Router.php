<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Exceptions\HttpException;

/**
 * Registo e resolução de rotas, com grupos (prefixo + middleware) e rotas nomeadas.
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @var array<string,Route> */
    private array $named = [];

    /** @var array<string,class-string<Middleware>> */
    private array $middlewareAliases = [];

    private string $prefix = '';

    /** @var list<string> */
    private array $groupMiddleware = [];

    /** @param class-string<Middleware> $class */
    public function alias(string $alias, string $class): void
    {
        $this->middlewareAliases[$alias] = $class;
    }

    /** @return class-string<Middleware> */
    public function middlewareClass(string $alias): string
    {
        return $this->middlewareAliases[$alias]
            ?? (class_exists($alias) ? $alias : throw new \InvalidArgumentException("Middleware desconhecido: {$alias}"));
    }

    /** @param array{0:class-string,1:string} $action */
    public function get(string $pattern, array $action): Route
    {
        return $this->add('GET', $pattern, $action);
    }

    /** @param array{0:class-string,1:string} $action */
    public function post(string $pattern, array $action): Route
    {
        return $this->add('POST', $pattern, $action);
    }

    /**
     * @param array{prefix?:string,middleware?:list<string>} $options
     * @param callable(Router):void $routes
     */
    public function group(array $options, callable $routes): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->prefix .= $options['prefix'] ?? '';
        $this->groupMiddleware = array_merge($this->groupMiddleware, $options['middleware'] ?? []);

        $routes($this);

        $this->prefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    /**
     * @return array{0:Route,1:array<string,string>}
     * @throws HttpException 404 se não existir; 405 se o método não for permitido
     */
    public function resolve(string $method, string $path): array
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            $params = $route->match($path);
            if ($params === null) {
                continue;
            }
            $pathMatched = true;
            if ($route->method() === $method) {
                return [$route, $params];
            }
        }

        throw new HttpException($pathMatched ? 405 : 404);
    }

    /** @param array<string,scalar> $params */
    public function path(string $name, array $params = []): string
    {
        if (!isset($this->named[$name])) {
            throw new \InvalidArgumentException("Rota inexistente: {$name}");
        }

        return $this->named[$name]->build($params);
    }

    /** @param array{0:class-string,1:string} $action */
    private function add(string $method, string $pattern, array $action): Route
    {
        $full = rtrim($this->prefix . $pattern, '/');
        $route = new Route(
            $method,
            $full === '' ? '/' : $full,
            $action,
            $this->groupMiddleware,
            function (string $name, Route $route): void {
                $this->named[$name] = $route;
            }
        );
        $this->routes[] = $route;

        return $route;
    }
}
