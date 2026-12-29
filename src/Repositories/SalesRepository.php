<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Descuentos por cantidad, cupones y zonas de envío. */
final class SalesRepository
{
    private ?array $discounts = null;

    public function __construct(private Database $db)
    {
    }

    /** @return array[] De menor a mayor cantidad. */
    public function volumeDiscounts(): array
    {
        return $this->discounts ??= $this->db->all('SELECT min_qty, percent FROM volume_discounts ORDER BY min_qty');
    }

    public function maxVolumePercent(): int
    {
        return (int) max([0, ...array_column($this->volumeDiscounts(), 'percent')]);
    }

    /** Cupón vigente, o null si no existe o venció. */
    public function coupon(string $code): ?array
    {
        return $code === '' ? null : $this->db->one(
            'SELECT code, percent FROM coupons WHERE code = ? AND is_active = 1 AND (expires_on IS NULL OR expires_on >= CURDATE())',
            [mb_strtoupper($code)]
        );
    }

    public function shippingZones(): array
    {
        return $this->db->all('SELECT * FROM shipping_zones WHERE is_active = 1 ORDER BY position, id');
    }

    /** Zona activa que cubre ese código postal, o null. */
    public function shippingZone(int $id, string $zip): ?array
    {
        return $this->db->one(
            'SELECT * FROM shipping_zones WHERE id = ? AND is_active = 1 AND ? BETWEEN zip_from AND zip_to',
            [$id, (int) $zip]
        );
    }
}
