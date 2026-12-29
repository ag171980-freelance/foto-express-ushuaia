<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CategoryRepository
{
    /** product_count: a la venta. total_count: incluye los ocultos. */
    private const SELECT =
        'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_count
         FROM categories c';

    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        return $this->db->all(self::SELECT . ' ORDER BY c.position, c.id');
    }

    public function find(int $id): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE c.id = ?', [$id]);
    }

    public function bySlug(string $slug): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE c.slug = ?', [$slug]);
    }

    public function slugExists(string $slug): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM categories WHERE slug = ?', [$slug]);
    }

    public function nextPosition(): int
    {
        return (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM categories');
    }

    public function save(int $id, array $category): void
    {
        $id ? $this->db->update('categories', $category, $id) : $this->db->insert('categories', $category);
    }

    /** Devuelve false, sin borrar nada, si la categoría tiene productos. */
    public function deleteIfEmpty(int $id): bool
    {
        return $this->db->run('DELETE FROM categories WHERE id = ? AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = ?)', [$id, $id]) > 0;
    }
}
