<?php
declare(strict_types=1);

namespace App\Core;

/** Relaciona método y ruta con un controlador. {slug} captura un tramo; {id} solo números. */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $action): void
    {
        $this->add('GET', $pattern, $action);
    }

    public function post(string $pattern, array $action): void
    {
        $this->add('POST', $pattern, $action);
    }

    /** @return array{0: array, 1: array} Controlador y parámetros de la ruta. */
    public function match(string $method, string $path): array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $pathExists = false;
        foreach ($this->routes as [$routeMethod, $regex, $action]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            if ($routeMethod === $method) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                if (isset($params['id'])) {
                    $params['id'] = (int) $params['id'];
                }
                return [$action, $params];
            }
            $pathExists = true;
        }
        throw $pathExists ? new HttpException(405, 'Esa acción no está permitida.') : HttpException::notFound();
    }

    private function add(string $method, string $pattern, array $action): void
    {
        $regex = str_replace('{id}', '(?<id>\d+)', $pattern);
        $regex = preg_replace('/\{(\w+)\}/', '(?<$1>[A-Za-z0-9_-]+)', $regex);
        $this->routes[] = [$method, "#^$regex$#", $action];
    }
}
