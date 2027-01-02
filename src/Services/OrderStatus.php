<?php
declare(strict_types=1);

namespace App\Services;

/** Estados de un pedido y cómo se pasa de uno al siguiente. */
enum OrderStatus: string
{
    case AwaitingPayment = 'pago';
    case InProduction = 'produccion';
    case Ready = 'listo';
    case Shipped = 'enviado';
    case Delivered = 'entregado';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Esperando el pago',
            self::InProduction => 'En producción',
            self::Ready => 'Listo para retirar',
            self::Shipped => 'En camino',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'hourglass-medium',
            self::InProduction => 'printer',
            self::Ready => 'storefront',
            self::Shipped => 'truck',
            self::Delivered => 'check-circle',
            self::Cancelled => 'x-circle',
        };
    }

    /** Color de la etiqueta. */
    public function tone(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'is-warn',
            self::Ready => 'is-ok',
            self::Delivered, self::Cancelled => 'is-done',
            default => '',
        };
    }

    /** Paso que sigue, o null si el pedido ya terminó. */
    public function next(bool $isPickup): ?self
    {
        return match ($this) {
            self::AwaitingPayment => self::InProduction,
            self::InProduction => $isPickup ? self::Ready : self::Shipped,
            self::Ready, self::Shipped => self::Delivered,
            default => null,
        };
    }

    /** Paso anterior, para corregir un error, o null si no hay. */
    public function previous(bool $isPickup): ?self
    {
        return match ($this) {
            self::InProduction => self::AwaitingPayment,
            self::Ready, self::Shipped => self::InProduction,
            self::Delivered => $isPickup ? self::Ready : self::Shipped,
            default => null,
        };
    }

    /** Texto del botón que lleva a este estado. */
    public function actionLabel(): string
    {
        return match ($this) {
            self::InProduction => 'Confirmar que llegó el pago',
            self::Ready => 'Marcar como listo para retirar',
            self::Shipped => 'Marcar como enviado',
            self::Delivered => 'Marcar como entregado',
            default => $this->label(),
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::Delivered, self::Cancelled], true);
    }
}
