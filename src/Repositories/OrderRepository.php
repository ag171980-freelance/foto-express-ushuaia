<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Services\OrderStatus;

final class OrderRepository
{
    private const PER_PAGE = 30;
    private const NUMBER_BASE = 1000;

    public function __construct(private Database $db)
    {
    }

    /** Número que ve la gente: FE-1001. */
    public static function number(int $id): string
    {
        return 'FE-' . (self::NUMBER_BASE + $id);
    }

    /** @param array[] $items Renglones, sin order_id. */
    public function create(array $order, array $items): array
    {
        $id = $this->db->insert('orders', $order);
        foreach ($items as &$item) {
            $item['id'] = $this->db->insert('order_items', $item + ['order_id' => $id]);
        }
        return ['id' => $id, 'itemIds' => array_column($items, 'id')];
    }

    public function find(int $id): ?array
    {
        return $this->withDetails($this->db->one('SELECT * FROM orders WHERE id = ?', [$id]));
    }

    public function byToken(string $token): ?array
    {
        return $this->withDetails($this->db->one('SELECT * FROM orders WHERE token = ?', [$token]));
    }

    public function forCustomer(int $customerId): array
    {
        $orders = $this->db->all('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT 50', [$customerId]);
        return array_map($this->withDetails(...), $orders);
    }

    /** @return array{0: string, 1: array} Condición y parámetros para un estado y una búsqueda. */
    private function filter(string $status, string $text): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($status === 'abiertos') {
            $where[] = "status NOT IN ('entregado', 'cancelado')";
        } elseif (OrderStatus::tryFrom($status)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = "(CONCAT(first_name, ' ', last_name) LIKE ? OR email LIKE ? OR phone LIKE ? OR dni = ? OR id = ?)";
            array_push($params, $like, $like, $like, $text, (int) digits($text) - self::NUMBER_BASE);
        }
        return [implode(' AND ', $where), $params];
    }

    /** @return array[] Todos los pedidos de un filtro, con sus productos, para exportarlos. */
    public function export(string $status, string $text): array
    {
        [$condition, $params] = $this->filter($status, $text);
        $items = [];
        foreach ($this->db->all("SELECT order_id, name, details, quantity FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE $condition) ORDER BY id", $params) as $item) {
            $items[$item['order_id']][] = $item;
        }
        return array_map(static function ($o) use ($items) {
            $own = $items[$o['id']] ?? [];
            return $o + ['number' => self::number((int) $o['id']), 'state' => OrderStatus::from($o['status']), 'items' => $own, 'units' => array_sum(array_column($own, 'quantity'))];
        }, $this->db->all("SELECT * FROM orders WHERE $condition ORDER BY id DESC", $params));
    }

    /** @return array{orders: array[], total: int, pages: int, page: int} */
    public function search(string $status, string $text, int $page): array
    {
        [$condition, $params] = $this->filter($status, $text);
        $total = (int) $this->db->value("SELECT COUNT(*) FROM orders WHERE $condition", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * self::PER_PAGE;
        $orders = $this->db->all(
            "SELECT o.*, (SELECT COALESCE(SUM(quantity), 0) FROM order_items i WHERE i.order_id = o.id) AS units
             FROM orders o WHERE $condition ORDER BY o.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        );
        return [
            'orders' => array_map(static fn ($o) => $o + ['number' => self::number((int) $o['id']), 'state' => OrderStatus::from($o['status'])], $orders),
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
        ];
    }

    /** @return array<string, int> Cantidad de pedidos por estado. */
    public function countByStatus(): array
    {
        return array_map('intval', array_column($this->db->all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status'), 'n', 'status'));
    }

    public function setStatus(int $id, OrderStatus $status): void
    {
        $this->db->update('orders', ['status' => $status->value], $id);
    }

    public function markPaid(int $id, int $adminId): void
    {
        $this->db->update('orders', ['paid_at' => date('Y-m-d H:i:s'), 'paid_by' => $adminId], $id);
    }

    public function markUnpaid(int $id): void
    {
        $this->db->update('orders', ['paid_at' => null, 'paid_by' => null, 'reminded_at' => null], $id);
    }

    /** Un pago por Mercado Pago lo pasa a producción. Devuelve false si ya estaba pago o cancelado. */
    public function markPaidOnline(int $id): bool
    {
        return $this->db->run(
            'UPDATE orders SET status = ?, paid_at = ?, paid_by = NULL WHERE id = ? AND status = ?',
            [OrderStatus::InProduction->value, date('Y-m-d H:i:s'), $id, OrderStatus::AwaitingPayment->value]
        ) === 1;
    }

    public function markPrinted(int $id): void
    {
        $this->db->update('orders', ['printed_at' => date('Y-m-d H:i:s')], $id);
    }

    /** Se le avisó que sigue sin pagar (ver UnpaidOrders). */
    public function markReminded(int $id): void
    {
        $this->db->run('UPDATE orders SET reminded_at = NOW() WHERE id = ?', [$id]);
    }

    /** Suma un renglón con fecha a la nota interna. */
    public function addNote(array $order, string $text): void
    {
        $this->setNote((int) $order['id'], ltrim("{$order['internal_note']}\n" . date('d/m/Y H:i') . ": $text"));
    }

    public function setNote(int $id, string $note): void
    {
        $this->db->update('orders', ['internal_note' => $note], $id);
    }

    private function withDetails(?array $order): ?array
    {
        return $order === null ? null : $order + [
            'number' => self::number((int) $order['id']),
            'state' => OrderStatus::from($order['status']),
            'items' => $this->db->all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]),
        ];
    }
}
