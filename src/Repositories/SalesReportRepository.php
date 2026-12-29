<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Services\SalesPeriod;

/** Ventas = pedidos cobrados y no cancelados, según el día en que se cobraron. */
final class SalesReportRepository
{
    private const PER_PAGE = 30;
    private const TOP_PRODUCTS = 10;
    private const SOLD = "o.paid_at >= ? AND o.paid_at < ? + INTERVAL 1 DAY AND o.status <> 'cancelado'";

    public function __construct(private Database $db)
    {
    }

    /** @return array{count: int, total: int} */
    public function summary(SalesPeriod $period): array
    {
        return $this->totals('SELECT COUNT(*) AS count, COALESCE(SUM(o.total), 0) AS total FROM orders o WHERE ' . self::SOLD, $this->range($period));
    }

    /** Pedidos abiertos que todavía no se cobraron, sin importar la fecha. @return array{count: int, total: int} */
    public function pending(): array
    {
        return $this->totals("SELECT COUNT(*) AS count, COALESCE(SUM(total), 0) AS total FROM orders WHERE paid_at IS NULL AND status NOT IN ('entregado', 'cancelado')");
    }

    /** @return array[] Cada día o mes del período, con label, count y total. */
    public function timeline(SalesPeriod $period): array
    {
        $rows = array_column($this->db->all(
            "SELECT DATE_FORMAT(o.paid_at, '{$period->sqlFormat()}') AS step, COUNT(*) AS count, SUM(o.total) AS total
             FROM orders o WHERE " . self::SOLD . ' GROUP BY step',
            $this->range($period)
        ), null, 'step');
        $steps = $period->steps();
        return array_map(static fn ($key, $label) => [
            'label' => $label,
            'count' => (int) ($rows[$key]['count'] ?? 0),
            'total' => (int) ($rows[$key]['total'] ?? 0),
        ], array_keys($steps), $steps);
    }

    public function byPaymentMethod(SalesPeriod $period): array
    {
        return $this->db->all(
            'SELECT o.payment_method, COUNT(*) AS count, SUM(o.total) AS total FROM orders o WHERE ' . self::SOLD . '
             GROUP BY o.payment_method ORDER BY total DESC',
            $this->range($period)
        );
    }

    public function topProducts(SalesPeriod $period): array
    {
        return $this->db->all(
            'SELECT i.name, SUM(i.quantity) AS units, SUM(i.total) AS total
             FROM order_items i JOIN orders o ON o.id = i.order_id WHERE ' . self::SOLD . '
             GROUP BY i.name ORDER BY total DESC, i.name LIMIT ' . self::TOP_PRODUCTS,
            $this->range($period)
        );
    }

    /** @return array{sales: array[], pages: int, page: int} */
    public function sales(SalesPeriod $period, int $count, int $page): array
    {
        $pages = max(1, (int) ceil($count / self::PER_PAGE));
        $page = max(1, min($page, $pages));
        $sales = $this->db->all(
            'SELECT o.id, o.first_name, o.last_name, o.payment_method, o.total, o.paid_at FROM orders o WHERE ' . self::SOLD . '
             ORDER BY o.paid_at DESC, o.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE,
            $this->range($period)
        );
        return [
            'sales' => array_map(static fn ($sale) => $sale + ['number' => OrderRepository::number((int) $sale['id'])], $sales),
            'pages' => $pages,
            'page' => $page,
        ];
    }

    private function totals(string $sql, array $params = []): array
    {
        return array_map('intval', $this->db->one($sql, $params));
    }

    private function range(SalesPeriod $period): array
    {
        return [$period->from->format('Y-m-d'), $period->to->format('Y-m-d')];
    }
}
