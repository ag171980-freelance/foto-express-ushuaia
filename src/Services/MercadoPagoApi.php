<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Llamadas a Mercado Pago: permiso de la cuenta (OAuth) y cobros (Checkout Pro con la API de Orders).
 * La aplicación se crea en Mercado Pago Developers y sus datos van en config/config.php (ver README).
 */
final class MercadoPagoApi
{
    private const API = 'https://api.mercadopago.com';
    private const AUTH = 'https://auth.mercadopago.com/authorization';
    private const CHECKOUT_HOST = '/(^|\.)mercadopago\.com(\.ar)?$/';

    private string $clientId;
    private string $clientSecret;
    private string $webhookSecret;
    private bool $isTest;
    private string $testToken;

    public function __construct(Config $config)
    {
        $app = (array) $config->get('mercadopago', []);
        $this->clientId = (string) ($app['client_id'] ?? '');
        $this->clientSecret = (string) ($app['client_secret'] ?? '');
        $this->webhookSecret = (string) ($app['webhook_secret'] ?? '');
        $this->isTest = (bool) ($app['test'] ?? false);
        $this->testToken = $this->isTest ? (string) ($app['test_token'] ?? '') : '';
    }

    /** ¿Están cargados los datos de la aplicación? */
    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function isTest(): bool
    {
        return $this->isTest;
    }

    /**
     * Access Token de la cuenta de prueba. Con el permiso de Conectar cuenta, un vendedor de prueba puede crear cobros
     * pero Mercado Pago falla al pagarlos. En modo real siempre está vacío.
     */
    public function testToken(): string
    {
        return $this->testToken;
    }

    /** ¿Es un usuario de prueba? Recibe lo que devuelve me(). */
    public static function isTestUser(array $user): bool
    {
        return in_array('test_user', (array) ($user['tags'] ?? []), true) || preg_match('/^TEST_?USER/i', (string) ($user['nickname'] ?? '')) === 1;
    }

    /** En modo de prueba, Mercado Pago solo acepta compradores con mail @testuser.com. */
    public function payerEmail(string $email): string
    {
        return $this->isTest && !str_ends_with(strtolower($email), '@testuser.com') ? 'comprador@testuser.com' : $email;
    }

    /** Clave para cifrar los permisos guardados. Si cambia client_secret hay que conectar la cuenta de nuevo. */
    public function cipherKey(): string
    {
        return hash('sha256', 'permisos|' . $this->clientSecret, true);
    }

    /** Pantalla de Mercado Pago donde el dueño da el permiso. */
    public function authUrl(string $state, string $verifier, string $redirectUri): string
    {
        return self::AUTH . '?' . http_build_query([
            'client_id' => $this->clientId,
            'response_type' => 'code',
            'platform_id' => 'mp',
            'state' => $state,
            'redirect_uri' => $redirectUri,
            'code_challenge' => self::base64Url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
        ]);
    }

    public function exchangeCode(string $code, string $verifier, string $redirectUri): array
    {
        return $this->oauth(['grant_type' => 'authorization_code', 'code' => $code, 'code_verifier' => $verifier, 'redirect_uri' => $redirectUri]);
    }

    public function refresh(string $refreshToken): array
    {
        return $this->oauth(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
    }

    /** Datos de la cuenta conectada: id, nickname, site_id. */
    public function me(string $token): array
    {
        return $this->request('GET', '/users/me', $token);
    }

    public function createOrder(string $token, array $order, string $idempotencyKey): array
    {
        return $this->request('POST', '/v1/orders', $token, $order, $idempotencyKey);
    }

    public function order(string $token, string $id): array
    {
        return $this->request('GET', '/v1/orders/' . rawurlencode($id), $token);
    }

    public function cancelOrder(string $token, string $id): array
    {
        return $this->request('POST', '/v1/orders/' . rawurlencode($id) . '/cancel', $token, [], "cancelar-$id");
    }

    /** ¿El aviso lo mandó Mercado Pago? Sin la clave secreta cargada no se acepta ninguno. */
    public function isSigned(string $signature, string $requestId, string $dataId): bool
    {
        $parts = [];
        foreach (explode(',', $signature) as $part) {
            [$key, $value] = array_map('trim', explode('=', $part, 2)) + [1 => ''];
            $parts[$key] = $value;
        }
        $timestamp = $parts['ts'] ?? '';
        $hash = $parts['v1'] ?? '';
        if ($this->webhookSecret === '' || $timestamp === '' || $hash === '') {
            return false;
        }
        $manifest = ($dataId !== '' ? 'id:' . strtolower($dataId) . ';' : '')
            . ($requestId !== '' ? "request-id:$requestId;" : '')
            . "ts:$timestamp;";
        return hash_equals(hash_hmac('sha256', $manifest, $this->webhookSecret), $hash);
    }

    /** Para no mandar nunca a un comprador fuera de Mercado Pago. */
    public static function isCheckoutUrl(string $url): bool
    {
        $parts = parse_url($url);
        return ($parts['scheme'] ?? '') === 'https' && preg_match(self::CHECKOUT_HOST, $parts['host'] ?? '') === 1;
    }

    public static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function oauth(array $grant): array
    {
        return $this->request('POST', '/oauth/token', null, $grant + [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);
    }

    private function request(string $method, string $path, ?string $token, ?array $body = null, string $idempotencyKey = ''): array
    {
        $headers = ['Accept: application/json', 'Content-Type: application/json'];
        if ($token !== null) {
            $headers[] = "Authorization: Bearer $token";
        }
        if ($idempotencyKey !== '') {
            $headers[] = "X-Idempotency-Key: $idempotencyKey";
        }
        $curl = curl_init(self::API . $path);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body ? json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
        }
        $raw = (string) curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $data = (array) json_decode($raw, true);
        if ($status < 200 || $status > 299) {
            // Solo el motivo: ni el pedido ni la respuesta completa, que pueden llevar permisos.
            $first = (array) ($data['errors'][0] ?? []);
            $reason = implode(' ', array_filter([
                (string) ($first['code'] ?? $data['error'] ?? ''),
                (string) ($first['message'] ?? $data['message'] ?? ''),
                implode(' ', array_filter((array) ($first['details'] ?? []), 'is_string')),
            ])) ?: curl_error($curl);
            throw new MercadoPagoException($status, "Mercado Pago, $method " . strtok($path, '?') . ": respuesta $status. " . mb_substr($reason, 0, 300));
        }
        return $data;
    }
}
