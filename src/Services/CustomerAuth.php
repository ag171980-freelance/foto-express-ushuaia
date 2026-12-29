<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;

/** Cuentas de los clientes de la tienda. Comprar sin cuenta siempre se puede. */
final class CustomerAuth
{
    private const PROFILE = ['first_name', 'last_name', 'phone', 'dni', 'address', 'city', 'zip', 'province', 'wants_promos'];
    private array|false|null $user = null;

    public function __construct(private Database $db, private Session $session, private Throttle $throttle)
    {
    }

    public function user(): ?array
    {
        $id = $this->session->get('customer_id');
        $this->user ??= $id ? ($this->db->one('SELECT * FROM customers WHERE id = ?', [$id]) ?? false) : false;
        return $this->user ?: null;
    }

    public function attempt(string $email, string $password): bool
    {
        $this->throttle->hit('login', 10, 15);
        $customer = $this->db->one('SELECT * FROM customers WHERE email = ?', [mb_strtolower($email)]);
        if (!$customer || !password_verify($password, $customer['password_hash'])) {
            return false;
        }
        $this->throttle->clear('login');
        $this->login((int) $customer['id']);
        return true;
    }

    public function emailExists(string $email): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM customers WHERE email = ?', [mb_strtolower($email)]);
    }

    public function register(array $data, string $password): void
    {
        $this->login($this->db->insert('customers', [
            'email' => mb_strtolower($data['email']),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ] + array_intersect_key($data, array_flip(self::PROFILE))));
    }

    public function updateProfile(array $data): void
    {
        $this->db->update('customers', array_intersect_key($data, array_flip(self::PROFILE)), (int) $this->user()['id']);
        $this->user = null;
    }

    public function logout(): void
    {
        $this->session->forget('customer_id');
        $this->session->regenerate();
        $this->user = null;
    }

    /** Token para crear una contraseña nueva, o null si no hay una cuenta con ese correo. */
    public function createResetToken(string $email): ?string
    {
        $id = $this->db->value('SELECT id FROM customers WHERE email = ?', [mb_strtolower($email)]);
        if (!$id) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $this->db->run('DELETE FROM password_resets WHERE customer_id = ?', [$id]);
        $this->db->run(
            'INSERT INTO password_resets (customer_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)',
            [$id, hash('sha256', $token)]
        );
        return $token;
    }

    public function isValidResetToken(string $token): bool
    {
        return $this->resetCustomerId($token) !== null;
    }

    public function resetPassword(string $token, string $password): bool
    {
        $id = $this->resetCustomerId($token);
        if ($id === null) {
            return false;
        }
        $this->db->update('customers', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], $id);
        $this->db->run('DELETE FROM password_resets WHERE customer_id = ?', [$id]);
        $this->login($id);
        return true;
    }

    private function resetCustomerId(string $token): ?int
    {
        $id = $this->db->value(
            'SELECT customer_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()',
            [hash('sha256', $token)]
        );
        return $id ? (int) $id : null;
    }

    private function login(int $id): void
    {
        $this->session->regenerate();
        $this->session->set('customer_id', $id);
        $this->user = null;
    }
}
