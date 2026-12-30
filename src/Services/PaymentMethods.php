<?php
declare(strict_types=1);

namespace App\Services;

/** Formas de pago. Con todas, el pedido se imprime recién cuando está pago.
    Mercado Pago se suma acá cuando esté la integración. */
final class PaymentMethods
{
    public const NAMES = [
        'transferencia' => 'Transferencia bancaria',
        'local' => 'Efectivo o tarjeta en sucursal',
        'mercadopago' => 'Mercado Pago',
    ];

    public function __construct(private Settings $settings)
    {
    }

    /** @return array[] Las que se pueden elegir para esa entrega. */
    public function available(): array
    {
        return array_values(array_filter([
            $this->settings->get('pay_transfer')
                ? ['id' => 'transferencia', 'icon' => 'bank', 'name' => self::NAMES['transferencia'], 'detail' => 'Te damos los datos al confirmar. Las imprimimos cuando se acredita.', 'pickupOnly' => false]
                : null,
            $this->settings->get('pay_store')
                ? ['id' => 'local', 'icon' => 'storefront', 'name' => self::NAMES['local'], 'detail' => 'Efectivo, débito o crédito. Las imprimimos una vez abonadas.', 'pickupOnly' => true]
                : null,
        ]));
    }

    public function isAllowed(string $id, bool $isPickup): bool
    {
        foreach ($this->available() as $method) {
            if ($method['id'] === $id) {
                return $isPickup || !$method['pickupOnly'];
            }
        }
        return false;
    }
}
