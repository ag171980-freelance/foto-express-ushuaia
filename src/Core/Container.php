<?php
declare(strict_types=1);

namespace App\Core;

use ReflectionClass;

/** Crea cada clase una sola vez, resolviendo por tipo lo que pide su constructor. */
final class Container
{
    private array $instances = [];

    public function __construct()
    {
        $this->instances[self::class] = $this;
    }

    public function set(string $class, object $instance): void
    {
        $this->instances[$class] = $instance;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function get(string $class): object
    {
        return $this->instances[$class] ??= $this->build($class);
    }

    private function build(string $class): object
    {
        $params = (new ReflectionClass($class))->getConstructor()?->getParameters() ?? [];
        return new $class(...array_map(fn ($param) => $this->get($param->getType()->getName()), $params));
    }
}
