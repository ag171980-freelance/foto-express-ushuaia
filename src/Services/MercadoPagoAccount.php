<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;

/**
 * La cuenta de Mercado Pago del local. El dueño da el permiso en la página de Mercado Pago y acá se guarda cifrado:
 * no pasan contraseñas y la plata entra directo a su cuenta. Dura 180 días y se renueva solo.
 */
final class MercadoPagoAccount
{
    private const RENEW_BEFORE = 45 * 86400;
    private const RETRY_AFTER = 6 * 3600;
    private const CIPHER = 'aes-256-gcm';

    private array|false|null $row = null;

    public function __construct(private Database $db, private MercadoPagoApi $api, private Settings $settings)
    {
    }

    /** ¿Se puede cobrar ahora? */
    public function isConnected(): bool
    {
        $row = $this->row();
        return $this->api->isConfigured() && $row && strtotime($row['expires_at']) > time() && $this->decrypt($row['access_token']) !== null;
    }

    /** @return array{name: string, connected_at: string, expires_at: string, needs_reconnect: bool}|null Para mostrar en el panel. */
    public function info(): ?array
    {
        $row = $this->row();
        return $row ? [
            'name' => $row['nickname'] !== '' ? $row['nickname'] : "Cuenta {$row['user_id']}",
            'connected_at' => $row['connected_at'],
            'expires_at' => $row['expires_at'],
            'needs_reconnect' => !$this->isConnected() || (bool) $row['renew_failed'],
        ] : null;
    }

    /** Número de la cuenta que cobra. */
    public function userId(): string
    {
        return (string) ($this->row()['user_id'] ?? '');
    }

    /** Permiso para operar. Si se acerca el vencimiento, antes lo renueva. */
    public function token(): string
    {
        $this->renewIfNeeded();
        return ($this->isConnected() ? ($this->api->testToken() ?: $this->decrypt($this->row()['access_token'])) : null)
            ?? throw new MercadoPagoException(401, 'No hay una cuenta de Mercado Pago conectada.');
    }

    /** @param array $grant Lo que devuelve Mercado Pago al dar el permiso. */
    public function connect(array $grant): void
    {
        $token = (string) ($grant['access_token'] ?? '');
        $userId = (string) ($grant['user_id'] ?? '');
        if ($token === '' || $userId === '') {
            throw new MercadoPagoException(200, 'Mercado Pago no mandó el permiso completo.');
        }
        try {
            $user = $this->api->me($token);
        } catch (MercadoPagoException $e) {
            if ($this->api->isTest()) {
                throw $e;
            }
            error_log($e->getMessage());   // el nombre es solo para mostrarlo: si falla, no importa
            $user = [];
        }
        // El permiso de una cuenta real cobra de verdad, aunque la web esté en modo de prueba.
        if ($this->api->isTest() && !MercadoPagoApi::isTestUser($user)) {
            throw new HttpException(422, 'Esa cuenta es real y la web está en modo de prueba. Conectá el vendedor de prueba.');
        }
        $nickname = (string) ($user['nickname'] ?? '');
        $this->db->transaction(function () use ($grant, $userId, $nickname) {
            $this->db->run('DELETE FROM mercadopago_account');
            $this->db->insert('mercadopago_account', ['id' => 1, 'user_id' => $userId, 'nickname' => mb_substr($nickname, 0, 80)] + $this->grantColumns($grant));
        });
        $this->row = null;
        $this->settings->save(['pay_mercadopago' => true]);
    }

    public function disconnect(): void
    {
        $this->db->run('DELETE FROM mercadopago_account');
        $this->row = null;
        $this->settings->save(['pay_mercadopago' => false]);
    }

    /** Pide un permiso nuevo cuando falta poco para que venza. Si no puede, el panel avisa que hay que conectar de nuevo. */
    public function renewIfNeeded(): void
    {
        $row = $this->row();
        if (!$row || !self::shouldRenew($row, time())) {
            return;
        }
        // El permiso para renovar sirve una sola vez: que no lo usen dos visitas a la vez.
        if (!$this->db->value("SELECT GET_LOCK('mercadopago-permiso', 0)")) {
            return;
        }
        try {
            $this->row = null;
            $row = $this->row();
            if (!$row || !self::shouldRenew($row, time())) {
                return;
            }
            $refresh = $this->decrypt($row['refresh_token']);
            $this->db->update('mercadopago_account', ['renew_tried_at' => date('Y-m-d H:i:s')], 1);
            if ($refresh === null || $refresh === '') {
                $this->db->update('mercadopago_account', ['renew_failed' => 1], 1);
                return;
            }
            $grant = $this->api->refresh($refresh);
            if (empty($grant['access_token'])) {
                throw new MercadoPagoException(400, 'Mercado Pago no mandó el permiso renovado.');
            }
            $this->db->update('mercadopago_account', $this->grantColumns($grant + ['refresh_token' => $refresh]), 1);
        } catch (MercadoPagoException $e) {
            error_log('No se pudo renovar el permiso. ' . $e->getMessage());
            if ($e->status >= 400 && $e->status < 500 && $e->status !== 429) {   // si no respondió, se vuelve a probar más tarde
                $this->db->update('mercadopago_account', ['renew_failed' => 1], 1);
            }
        } finally {
            $this->row = null;
            $this->db->value("SELECT RELEASE_LOCK('mercadopago-permiso')");
        }
    }

    public static function shouldRenew(array $row, int $now): bool
    {
        return strtotime($row['expires_at']) - $now < self::RENEW_BEFORE
            && ($row['renew_tried_at'] === null || $now - strtotime($row['renew_tried_at']) > self::RETRY_AFTER);
    }

    /** Consulta si el permiso sigue vigente: el dueño puede quitarlo desde su cuenta de Mercado Pago. */
    public function verify(): void
    {
        if (!$this->isConnected()) {
            return;
        }
        try {
            $this->api->me($this->token());
        } catch (MercadoPagoException $e) {
            if ($e->status !== 401 && $e->status !== 403) {
                throw $e;
            }
            $this->disconnect();
        }
    }

    private function grantColumns(array $grant): array
    {
        return [
            'access_token' => $this->encrypt((string) $grant['access_token']),
            'refresh_token' => $this->encrypt((string) ($grant['refresh_token'] ?? '')),
            'expires_at' => date('Y-m-d H:i:s', time() + (int) ($grant['expires_in'] ?? 15552000)),
            'renew_tried_at' => null,
            'renew_failed' => 0,
        ];
    }

    private function row(): ?array
    {
        return ($this->row ??= $this->db->one('SELECT * FROM mercadopago_account WHERE id = 1') ?? false) ?: null;
    }

    private function encrypt(string $text): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($text, self::CIPHER, $this->api->cipherKey(), OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $encrypted);
    }

    /** Null si no se puede leer, por ejemplo porque cambió la clave de la aplicación. */
    private function decrypt(string $stored): ?string
    {
        $bytes = (string) base64_decode($stored, true);
        if (strlen($bytes) < 28) {
            return null;
        }
        $text = openssl_decrypt(substr($bytes, 28), self::CIPHER, $this->api->cipherKey(), OPENSSL_RAW_DATA, substr($bytes, 0, 12), substr($bytes, 12, 16));
        return $text === false ? null : $text;
    }
}
