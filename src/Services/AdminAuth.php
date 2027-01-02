<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\Admin\AuthController;
use App\Core\Database;
use App\Core\Session;

/** Ingreso al panel. */
final class AdminAuth
{
    public const PASSWORD_RULE = 'Usá entre 10 y 72 caracteres.';

    private const RESET_TTL = 3600;

    private array|false|null $user = null;

    public function __construct(private Database $db, private Session $session, private Throttle $throttle)
    {
    }

    public function attempt(string $email, string $password): bool
    {
        $this->throttle->hit('admin-login', 8, 15);
        $admin = $this->db->one('SELECT * FROM admins WHERE email = ?', [mb_strtolower($email)]);
        if (!$admin || !password_verify($password, $admin['password_hash']) || !$admin['is_active']) {
            return false;
        }
        $this->login((int) $admin['id'], $admin['password_hash']);
        return true;
    }

    /** Token para crear una contraseña nueva, o null si no hay una cuenta activa con ese correo. */
    public function createResetToken(string $email): ?string
    {
        $admin = $this->db->one('SELECT * FROM admins WHERE email = ? AND is_active = 1', [mb_strtolower($email)]);
        return $admin ? self::resetToken($admin, time() + self::RESET_TTL) : null;
    }

    public function isValidResetToken(string $token): bool
    {
        return $this->resetAdmin($token) !== null;
    }

    /** Guarda la contraseña nueva e ingresa. Las sesiones que estaban abiertas se cierran. */
    public function resetPassword(string $token, string $password): bool
    {
        $admin = $this->resetAdmin($token);
        if (!$admin) {
            return false;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->db->update('admins', ['password_hash' => $hash], (int) $admin['id']);
        $this->login((int) $admin['id'], $hash);
        return true;
    }

    /** Se consulta en cada pedido: al desactivar la cuenta o cambiarle la contraseña, pierde el acceso en el momento. */
    public function user(): ?array
    {
        return ($this->user ??= $this->load() ?? false) ?: null;
    }

    public function can(Permission $permission): bool
    {
        return $this->isSuper() || in_array($permission, $this->permissions(), true);
    }

    /** ¿Puede entrar a esta ruta? Salir y cambiar la contraseña propia, siempre. */
    public function canRun(string $controller, string $action, array $params): bool
    {
        if ($this->isSuper() || $controller === AuthController::class) {
            return $this->user() !== null;
        }
        $permission = Permission::forAction($controller, $action, $params);
        return $permission !== null && $this->can($permission);
    }

    /** Primera pantalla a la que tiene acceso. */
    public function home(): string
    {
        return $this->isSuper() ? '/admin' : (($this->permissions()[0] ?? null)?->path() ?? '/admin/clave');
    }

    public function isSuper(): bool
    {
        return ($this->user()['role'] ?? '') === AdminRole::Super->value;
    }

    /** @return Permission[] */
    private function permissions(): array
    {
        return Permission::parse($this->user()['permissions'] ?? '');
    }

    public static function isValidPassword(string $password): bool
    {
        return mb_strlen($password) >= 10 && strlen($password) <= 72;   // bcrypt ignora lo que pasa de 72 bytes
    }

    public function changePassword(string $current, string $new): bool
    {
        $admin = $this->user();
        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            return false;
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $this->db->update('admins', ['password_hash' => $hash], (int) $admin['id']);
        $this->session->regenerate();
        $this->session->set('admin_key', self::sessionKey($hash));
        return true;
    }

    public function logout(): void
    {
        $this->session->forget('admin_id');
        $this->session->forget('admin_key');
        $this->session->regenerate();
    }

    private function login(int $id, string $passwordHash): void
    {
        $this->throttle->clear('admin-login');
        $this->session->regenerate();
        $this->session->set('admin_id', $id);
        $this->session->set('admin_key', self::sessionKey($passwordHash));
        $this->user = null;
    }

    private function resetAdmin(string $token): ?array
    {
        [$id, $expires] = array_map('intval', explode('-', $token) + [0, 0]);
        $admin = $expires >= time() ? $this->db->one('SELECT * FROM admins WHERE id = ? AND is_active = 1', [$id]) : null;
        return $admin && hash_equals(self::resetToken($admin, $expires), $token) ? $admin : null;
    }

    /** Se firma con la contraseña y el correo actuales: al cambiar cualquiera de los dos deja de servir, sin guardar nada en la base. */
    private static function resetToken(array $admin, int $expires): string
    {
        $data = "{$admin['id']}-$expires";
        return "$data-" . hash_hmac('sha256', "admin-reset|$data|{$admin['email']}", $admin['password_hash']);
    }

    private function load(): ?array
    {
        $id = $this->session->get('admin_id');
        $admin = $id ? $this->db->one('SELECT * FROM admins WHERE id = ? AND is_active = 1', [$id]) : null;
        return $admin && hash_equals(self::sessionKey($admin['password_hash']), (string) $this->session->get('admin_key')) ? $admin : null;
    }

    /** Ata la sesión a la contraseña con la que se ingresó. */
    private static function sessionKey(string $passwordHash): string
    {
        return hash('sha256', $passwordHash);
    }
}
