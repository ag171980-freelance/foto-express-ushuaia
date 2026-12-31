<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Services\AdminRole;
use App\Services\Permission;

/** Cuentas del panel. Las de superadmin se crean solo por consola (bin/crear-admin.php). */
final class AdminRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        return $this->db->all("SELECT id, name, email, role, permissions, is_active FROM admins ORDER BY role = 'superadmin' DESC, name");
    }

    /** Una cuenta que se puede administrar desde el panel: nunca un superadmin. */
    public function findAdmin(int $id): ?array
    {
        return $this->db->one('SELECT id, name, email, role, permissions, is_active FROM admins WHERE id = ? AND role = ?', [$id, AdminRole::Admin->value]);
    }

    public function name(?int $id): string
    {
        return $id ? (string) $this->db->value('SELECT name FROM admins WHERE id = ?', [$id]) : '';
    }

    public function emailTaken(string $email, int $exceptId): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM admins WHERE email = ? AND id <> ?', [$email, $exceptId]);
    }

    /** @param Permission[] $permissions */
    public function create(string $name, string $email, string $password, array $permissions): void
    {
        $this->db->insert('admins', [
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => AdminRole::Admin->value,
            'permissions' => Permission::join($permissions),
        ]);
    }

    /** @param Permission[] $permissions */
    public function update(int $id, string $name, string $email, array $permissions): void
    {
        $this->db->update('admins', ['name' => $name, 'email' => $email, 'permissions' => Permission::join($permissions)], $id);
    }

    public function setPassword(int $id, string $password): void
    {
        $this->db->update('admins', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], $id);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->update('admins', ['is_active' => $active], $id);
    }
}
