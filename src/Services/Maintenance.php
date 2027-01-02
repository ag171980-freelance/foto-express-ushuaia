<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Limpieza de lo que vence. Corre sola una vez por día al usar el panel, o con bin/limpiar.php. */
final class Maintenance
{
    private const MARKER = ROOT . '/storage/logs/ultima-limpieza';

    public function __construct(private PhotoStorage $photos, private Throttle $throttle, private Database $db, private MercadoPagoPayments $mercadoPago, private UnpaidOrders $unpaid)
    {
    }

    public function runDaily(): void
    {
        if (!is_file(self::MARKER) || filemtime(self::MARKER) < time() - 86400) {
            $this->run();
        }
    }

    public function run(): int
    {
        touch(self::MARKER);
        $this->throttle->deleteOld();
        $this->db->run('DELETE FROM password_resets WHERE expires_at < NOW()');
        $deleted = $this->photos->deleteAbandoned();
        $this->mercadoPago->syncOpen();
        try {
            $this->unpaid->run();
        } catch (\Throwable $e) {   // que una falla acá no deje sin abrir el panel
            error_log('Pedidos sin pagar: ' . $e->getMessage());
        }
        return $deleted;
    }
}
