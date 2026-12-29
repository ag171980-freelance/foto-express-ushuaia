<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Preguntas frecuentes y consultas recibidas. */
final class ContentRepository
{
    public const TOPICS = ['pedido' => 'Pedido', 'pago' => 'Pagos y descuentos', 'envio' => 'Envíos y retiro', 'calidad' => 'Calidad'];
    public const REASONS = [
        'producto' => 'Consulta sobre productos o precios',
        'estado' => 'Estado de mi pedido',
        'problema' => 'Problema con un pedido',
        'otro' => 'Otra consulta',
    ];

    public function __construct(private Database $db)
    {
    }

    public function faqs(bool $onlyHome = false): array
    {
        return $this->db->all('SELECT * FROM faqs WHERE is_active = 1' . ($onlyHome ? ' AND on_home = 1' : '') . ' ORDER BY position, id');
    }

    public function messages(): array
    {
        return $this->db->all('SELECT * FROM messages ORDER BY is_read, created_at DESC LIMIT 200');
    }

    public function addMessage(array $message): void
    {
        $this->db->insert('messages', $message);
    }

    public function toggleMessageRead(int $id): void
    {
        $this->db->run('UPDATE messages SET is_read = 1 - is_read WHERE id = ?', [$id]);
    }

    public function deleteMessage(int $id): void
    {
        $this->db->run('DELETE FROM messages WHERE id = ?', [$id]);
    }

    public function unreadMessages(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    }
}
