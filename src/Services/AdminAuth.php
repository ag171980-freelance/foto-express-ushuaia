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
        $this->throttle->clear('admin-login');
        $this->session->regenerate();
        $this->session->set('admin_id', (int) $admin['id']);
        $this->session->set('admin_key', self::sessionKey($admin['password_hash']));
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
