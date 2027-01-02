<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\OrderRepository;

/**
 * Pedidos que nadie paga. Los de Mercado Pago se cancelan solos, con un aviso el día anterior.
 * Los de transferencia o pago en el local no: puede que ya los hayan pagado y falte marcarlos, así que se le avisa al local.
 */
final class UnpaidOrders
{
    public const DAYS = 7;
    private const MAX_PER_RUN = 20;

    public function __construct(
        private Database $db,
        private OrderRepository $orders,
        private OrderService $service,
        private OrderMailer $mailer,
        private MercadoPagoPayments $mercadoPago
    ) {
    }

    public function run(): void
    {
        $this->cancelExpired();   // antes que los avisos: nadie pasa de avisado a cancelado en la misma corrida
        $this->remind();
        $this->tellShop();
    }

    private function cancelExpired(): void
    {
        // 23 horas y no 24, para que no se corra un día si la limpieza de hoy empieza un poco antes que la de ayer.
        foreach ($this->unpaid('payment_method = ? AND reminded_at < NOW() - INTERVAL 23 HOUR', self::DAYS) as $id) {
            if (!$this->mercadoPago->isSurelyUnpaid($this->orders->find($id))) {
                continue;   // pagó recién, se está procesando o Mercado Pago no responde: se vuelve a mirar mañana
            }
            $order = $this->orders->find($id);
            try {
                $this->service->cancel($order);
            } catch (HttpException $e) {
                error_log("No se canceló el pedido {$order['number']}: " . $e->getMessage());
                continue;
            }
            $this->orders->addNote($order, 'se canceló solo, después de ' . self::DAYS . ' días sin pago.');
            $this->mailer->expired($order, self::DAYS);
        }
    }

    private function remind(): void
    {
        foreach ($this->unpaid('payment_method = ? AND reminded_at IS NULL', self::DAYS - 1) as $id) {
            $order = $this->orders->find($id);
            // Sin aviso no hay cancelación: si el mail no sale, se prueba otra vez mañana.
            if ($this->mercadoPago->isSurelyUnpaid($order) && $this->mailer->aboutToExpire($order)) {
                $this->orders->markReminded($id);
            }
        }
    }

    private function tellShop(): void
    {
        $ids = $this->unpaid('payment_method <> ? AND reminded_at IS NULL', self::DAYS);
        if ($ids && $this->mailer->unpaidForShop(array_map($this->orders->find(...), $ids), self::DAYS)) {
            array_map($this->orders->markReminded(...), $ids);
        }
    }

    /** @return int[] Pedidos sin pagar con esa antigüedad, del más viejo al más nuevo. */
    private function unpaid(string $condition, int $days): array
    {
        return array_map('intval', array_column($this->db->all(
            "SELECT id FROM orders WHERE status = 'pago' AND created_at < NOW() - INTERVAL $days DAY AND $condition ORDER BY id LIMIT " . self::MAX_PER_RUN,
            [MercadoPagoPayments::METHOD]
        ), 'id'));
    }
}
