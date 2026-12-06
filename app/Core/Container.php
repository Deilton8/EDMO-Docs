<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Contentor de injecção de dependências mínimo, com autowiring por reflexão.
 * Classes pedidas via get() são partilhadas (singleton); make() cria sempre uma nova.
 */
final class Container
{
    /** @var array<string,object> */
    private array $instances = [];

    /** @var array<string,Closure> */
    private array $factories = [];

    public function instance(string $id, object $object): void
    {
        $this->instances[$id] = $object;
    }

    public function factory(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->factories[$id])) {
            return $this->instances[$id] = ($this->factories[$id])($this);
        }

        return $this->instances[$id] = $this->make($id);
    }

    /**
     * Instancia uma classe resolvendo o construtor automaticamente.
     *
     * @param array<string,mixed> $parameters valores explícitos por nome de parâmetro
     */
    public function make(string $class, array $parameters = []): object
    {
        if (!class_exists($class)) {
            throw new RuntimeException("Classe não encontrada: {$class}");
        }

        $constructor = (new ReflectionClass($class))->getConstructor();
        if ($constructor === null) {
            return new $class();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (array_key_exists($name, $parameters)) {
                $arguments[] = $parameters[$name];
                continue;
            }

            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->get($type->getName());
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            throw new RuntimeException("Não foi possível resolver o parâmetro \${$name} de {$class}.");
        }

        return new $class(...$arguments);
    }
}
