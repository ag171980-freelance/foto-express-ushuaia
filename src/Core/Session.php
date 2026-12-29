<?php
declare(strict_types=1);

namespace App\Core;

/** Sesión, avisos de una sola vez y token contra envíos desde otros sitios (CSRF). */
final class Session
{
    public function __construct(private Config $config)
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('fotoexpress');
        session_set_cookie_params([
            'path' => $config->basePath() . '/',
            'httponly' => true,
            'secure' => str_starts_with((string) $config->get('base_url'), 'https://'),
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Cambia el identificador al ingresar o salir, para que uno robado antes no sirva. */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Suelta la sesión para que otros pedidos de la misma persona (varias subidas a la vez) no esperen. */
    public function release(): void
    {
        session_write_close();
    }

    public function flash(string $message, string $type = 'ok'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    public function pullFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    public function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function isValidCsrf(string $token): bool
    {
        return $token !== '' && hash_equals($this->csrfToken(), $token);
    }
}
