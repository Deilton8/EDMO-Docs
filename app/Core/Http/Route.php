<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Definição de uma rota: método, padrão, acção, nome e middlewares.
 */
final class Route
{
    private ?string $name = null;
    private string $regex;

    /** @var list<string> */
    private array $paramNames = [];

    /**
     * @param array{0:class-string,1:string} $action
     * @param list<string> $middleware
     * @param (\Closure(string,Route):void)|null $onNamed chamada quando a rota recebe um nome
     */
    public function __construct(
        private string $method,
        private string $pattern,
        private array $action,
        private array $middleware = [],
        private ?\Closure $onNamed = null
    ) {
        $this->compile();
    }

    public function name(string $name): self
    {
        $this->name = $name;
        if ($this->onNamed !== null) {
            ($this->onNamed)($name, $this);
        }

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function pattern(): string
    {
        return $this->pattern;
    }

    /** @return array{0:class-string,1:string} */
    public function action(): array
    {
        return $this->action;
    }

    /** @return list<string> */
    public function middleware(): array
    {
        return $this->middleware;
    }

    /** @return array<string,string>|null parâmetros capturados, ou null se não corresponder */
    public function match(string $path): ?array
    {
        if (preg_match($this->regex, $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($this->paramNames as $name) {
            $params[$name] = $matches[$name];
        }

        return $params;
    }

    /** @param array<string,scalar> $params */
    public function build(array $params): string
    {
        return (string) preg_replace_callback(
            '/\{(\w+)(?::[^}]+)?\}/',
            static fn (array $m): string => rawurlencode((string) ($params[$m[1]] ?? '')),
            $this->pattern
        );
    }

    /** `{id}` aceita só dígitos; `{nome}` aceita qualquer segmento; `{x:regex}` é personalizável. */
    private function compile(): void
    {
        $regex = preg_replace_callback(
            '/\{(\w+)(?::([^}]+))?\}/',
            function (array $m): string {
                $this->paramNames[] = $m[1];
                $expression = $m[2] ?? ($m[1] === 'id' ? '[0-9]+' : '[^/]+');

                return '(?P<' . $m[1] . '>' . $expression . ')';
            },
            $this->pattern
        );

        $this->regex = '#^' . $regex . '$#';
    }
}
