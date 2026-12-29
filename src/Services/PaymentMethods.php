<?php
declare(strict_types=1);

namespace App\Services;

/** Formas de pago. Mercado Pago se suma acá cuando esté la integración. */
final class PaymentMethods
{
    public const NAMES = [
        'transferencia' => 'Transferencia bancaria',
        'efectivo' => 'Efectivo al retirar',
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
                ? ['id' => 'transferencia', 'icon' => 'bank', 'name' => self::NAMES['transferencia'], 'detail' => 'Te damos los datos al confirmar.', 'pickupOnly' => false]
                : null,
            $this->settings->get('pay_cash')
                ? ['id' => 'efectivo', 'icon' => 'money', 'name' => self::NAMES['efectivo'], 'detail' => 'Pagás cuando buscás tus fotos.', 'pickupOnly' => true]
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

    /** ¿Pasar a ese estado significa que se cobró? El efectivo, al entregar; el resto, al confirmar el pago. */
    public static function isCollectedAt(string $id, OrderStatus $status): bool
    {
        return $status === ($id === 'efectivo' ? OrderStatus::Delivered : OrderStatus::InProduction);
    }

    /** El efectivo se cobra al retirar, así que el pedido arranca directo. */
    public function initialStatus(string $id): OrderStatus
    {
        return $id === 'efectivo' ? OrderStatus::InProduction : OrderStatus::AwaitingPayment;
    }
}
