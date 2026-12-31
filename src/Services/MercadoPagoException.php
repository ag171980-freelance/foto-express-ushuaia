<?php
declare(strict_types=1);

namespace App\Services;

/** Mercado Pago no respondió (status 0) o rechazó lo que se le pidió. */
final class MercadoPagoException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}
