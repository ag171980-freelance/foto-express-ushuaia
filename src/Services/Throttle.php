<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;

/** Limita cuántas veces se puede repetir una acción desde la misma conexión. */
final class Throttle
{
    public function __construct(private Database $db, private Request $request)
    {
    }

    /** Corta si se pasó del límite; si no, cuenta este intento. */
    public function hit(string $action, int $limit, int $minutes): void
    {
        $this->check($action, $limit, $minutes);
        $this->db->insert('throttle_hits', ['bucket' => $this->bucket($action)]);
    }

    /** Se guarda un hash y no la dirección IP. */
    private function bucket(string $action): string
    {
        return hash('sha256', $action . '|' . $this->request->ip());
    }

    private function check(string $action, int $limit, int $minutes): void
    {
        $hits = (int) $this->db->value(
            "SELECT COUNT(*) FROM throttle_hits WHERE bucket = ? AND created_at > NOW() - INTERVAL $minutes MINUTE",
            [$this->bucket($action)]
        );
        if ($hits >= $limit) {
            throw new HttpException(429, 'Demasiados intentos seguidos. Esperá unos minutos y probá de nuevo.');
        }
    }

    /** Tope diario para todo el sitio, sin importar quién lo use. Devuelve false si ya se llegó. */
    public function allowPerDay(string $action, int $limit): bool
    {
        $bucket = hash('sha256', $action);
        $hits = (int) $this->db->value('SELECT COUNT(*) FROM throttle_hits WHERE bucket = ? AND created_at > NOW() - INTERVAL 1 DAY', [$bucket]);
        if ($hits >= $limit) {
            return false;
        }
        $this->db->insert('throttle_hits', ['bucket' => $bucket]);
        return true;
    }

    public function clear(string $action): void
    {
        $this->db->run('DELETE FROM throttle_hits WHERE bucket = ?', [$this->bucket($action)]);
    }

    public function deleteOld(): void
    {
        $this->db->run('DELETE FROM throttle_hits WHERE created_at < NOW() - INTERVAL 1 DAY');
    }
}
