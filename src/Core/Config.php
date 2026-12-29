<?php
declare(strict_types=1);

namespace App\Core;

/** Configuración del servidor (config/config.php). Se lee con puntos: get('db.host'). */
final class Config
{
    public function __construct(private array $values)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->values;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /** Subcarpeta donde vive la web ('' en la raíz del dominio). */
    public function basePath(): string
    {
        return rtrim((string) parse_url((string) $this->get('base_url'), PHP_URL_PATH), '/');
    }
}
