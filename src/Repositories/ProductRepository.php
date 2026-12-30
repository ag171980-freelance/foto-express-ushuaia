<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Catálogo: productos, imágenes y opciones. */
final class ProductRepository
{
    private const SORTS = [
        'popularidad' => 'p.position, p.id',
        'novedades' => 'p.created_at DESC, p.id DESC',
        'precio-asc' => 'p.price, p.position',
        'precio-desc' => 'p.price DESC, p.position',
        'nombre' => 'p.name',
    ];

    public function __construct(private Database $db)
    {
    }

    public static function sortKeys(): array
    {
        return array_keys(self::SORTS);
    }

    /** Todos los productos a la venta, con imágenes y opciones. */
    public function active(): array
    {
        return $this->hydrate($this->db->all($this->select('p.is_active = 1', self::SORTS['popularidad'])));
    }

    public function activeInCategory(int $categoryId, string $sort = 'popularidad', int $limit = 100): array
    {
        $order = self::SORTS[$sort] ?? self::SORTS['popularidad'];
        return $this->hydrate($this->db->all($this->select('p.is_active = 1 AND p.category_id = ?', $order) . " LIMIT $limit", [$categoryId]));
    }

    /** Tamaños de copia a la venta, de menor a mayor. */
    public function prints(): array
    {
        return $this->hydrate($this->db->all(
            $this->select("p.is_active = 1 AND p.kind = 'print'", 'p.width_cm * p.height_cm, p.id')
        ));
    }

    public function activeBySlug(string $slug): ?array
    {
        return $this->hydrate($this->db->all($this->select('p.is_active = 1 AND p.slug = ?', 'p.id'), [$slug]))[0] ?? null;
    }

    public function find(int $id): ?array
    {
        return $this->hydrate($this->db->all($this->select('p.id = ?', 'p.id'), [$id]))[0] ?? null;
    }

    /** Para el panel: incluye los productos ocultos. Sin categoría, trae los de todas. */
    public function everything(?int $categoryId = null): array
    {
        $where = $categoryId === null ? '1 = 1' : 'p.category_id = ?';
        return $this->hydrate($this->db->all(
            $this->select($where, 'c.position, c.id, p.position, p.id'),
            $categoryId === null ? [] : [$categoryId]
        ));
    }

    public function slugExists(string $slug): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM products WHERE slug = ?', [$slug]);
    }

    /** @param array[] $options Cada una con label y price (o null). */
    public function save(int $id, array $product, array $options): int
    {
        return $this->db->transaction(function () use ($id, $product, $options) {
            if ($id) {
                $this->db->update('products', $product, $id);
            } else {
                $id = $this->db->insert('products', $product);
            }
            $this->db->run('DELETE FROM product_options WHERE product_id = ?', [$id]);
            foreach (array_values($options) as $i => $option) {
                $this->db->insert('product_options', $option + ['product_id' => $id, 'position' => $i]);
            }
            return $id;
        });
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->update('products', ['is_active' => $active], $id);
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM products WHERE id = ?', [$id]);
    }

    public function addImage(int $productId, string $path): void
    {
        $next = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM product_images WHERE product_id = ?', [$productId]);
        $this->db->insert('product_images', ['product_id' => $productId, 'path' => $path, 'position' => $next]);
    }

    /** Quita la imagen y devuelve su archivo, o null si no era de ese producto. */
    public function removeImage(int $productId, int $imageId): ?string
    {
        $path = $this->db->value('SELECT path FROM product_images WHERE id = ? AND product_id = ?', [$imageId, $productId]);
        if ($path === false) {
            return null;
        }
        $this->db->run('DELETE FROM product_images WHERE id = ?', [$imageId]);
        return $path;
    }

    private function select(string $where, string $order): string
    {
        return "SELECT p.*, c.slug AS category_slug, c.name AS category_name
                FROM products p JOIN categories c ON c.id = p.category_id WHERE $where ORDER BY $order";
    }

    /** Suma imágenes y opciones con una consulta de cada una, sin importar cuántos productos sean. */
    private function hydrate(array $products): array
    {
        if (!$products) {
            return [];
        }
        $ids = array_column($products, 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $images = $this->groupByProduct($this->db->all("SELECT * FROM product_images WHERE product_id IN ($marks) ORDER BY position, id", $ids));
        $options = $this->groupByProduct($this->db->all("SELECT * FROM product_options WHERE product_id IN ($marks) ORDER BY position, id", $ids));

        return array_map(static fn ($p) => [
            'images' => $images[$p['id']] ?? [],
            'options' => $options[$p['id']] ?? [],
            'image' => $images[$p['id']][0]['path'] ?? '',
            'title' => match (true) {
                $p['kind'] !== 'print' => $p['name'],
                $p['window_width_cm'] > 0 => "Foto tipo {$p['name']}",
                default => "Foto {$p['name']}",
            },
            'path' => ($p['kind'] === 'print' ? '/revelar/' : '/producto/') . $p['slug'],
            'width_cm' => (float) $p['width_cm'],
            'height_cm' => (float) $p['height_cm'],
            'window_width_cm' => (float) $p['window_width_cm'],
            'window_height_cm' => (float) $p['window_height_cm'],
        ] + $p, $products);
    }

    private function groupByProduct(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['product_id']][] = $row;
        }
        return $groups;
    }
}
