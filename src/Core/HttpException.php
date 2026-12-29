<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Corta el pedido con un código HTTP y un mensaje que se le puede mostrar a la persona. */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '', public readonly array $data = [])
    {
        parent::__construct($message);
    }

    public static function notFound(): self
    {
        return new self(404, 'No encontramos esa página.');
    }
}
