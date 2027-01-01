<?php
declare(strict_types=1);

namespace App\Services;

/** Recorrido del pedido, para la página del pedido y los mails: lo que ya pasó, dónde está y lo que falta. */
final class OrderSteps
{
    public const TODO = 0;
    public const CURRENT = 1;
    public const DONE = 2;

    /** @return array<array{phase: int, icon: string, label: string}> Vacío si está cancelado: no hay próximos pasos. */
    public static function for(array $order): array
    {
        $handover = $order['is_pickup'] ? OrderStatus::Ready : OrderStatus::Shipped;
        $path = [OrderStatus::AwaitingPayment, OrderStatus::InProduction, $handover, OrderStatus::Delivered];
        $current = array_search($order['state'], $path, true);
        if ($current === false) {
            return [];
        }
        // [falta, ahora, ya pasó]
        $labels = [
            ['Pago', 'Esperando el pago', 'Pagado'],
            ['Impresión', 'En impresión', 'Impreso'],
            $order['is_pickup'] ? ['Listo para retirar', 'Listo para retirar', 'Listo'] : ['En camino', 'En camino', 'Enviado'],
            ['Entregado', 'Entregado', 'Entregado'],
        ];
        $steps = [['phase' => self::DONE, 'icon' => 'check', 'label' => 'Recibido']];
        foreach ($path as $i => $status) {
            $isDone = $i < $current || $order['state'] === OrderStatus::Delivered;
            $phase = $isDone ? self::DONE : ($i === $current ? self::CURRENT : self::TODO);
            $steps[] = ['phase' => $phase, 'icon' => $isDone ? 'check' : $status->icon(), 'label' => $labels[$i][$phase]];
        }
        return $steps;
    }
}
