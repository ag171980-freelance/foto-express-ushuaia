<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;

/** Ingreso al panel. */
final class AdminAuth
{
    private array|false|null $user = null;

    public function __construct(private Database $db, private Session $session, private Throttle $throttle)
    {
    }

    public function attempt(string $email, string $password): bool
    {
        $this->throttle->hit('admin-login', 8, 15);
        $admin = $this->db->one('SELECT * FROM admins WHERE email = ?', [mb_strtolower($email)]);
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            return false;
        }
        $this->throttle->clear('admin-login');
        $this->session->regenerate();
        $this->session->set('admin_id', (int) $admin['id']);
        return true;
    }

    public function user(): ?array
    {
        $id = $this->session->get('admin_id');
        $this->user ??= $id ? ($this->db->one('SELECT * FROM admins WHERE id = ?', [$id]) ?? false) : false;
        return $this->user ?: null;
    }

    public function changePassword(string $current, string $new): bool
    {
        $admin = $this->user();
        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            return false;
        }
        $this->db->update('admins', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], (int) $admin['id']);
        $this->session->regenerate();
        return true;
    }

    public function logout(): void
    {
        $this->session->forget('admin_id');
        $this->session->regenerate();
    }
}
