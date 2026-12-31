<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;

/**
 * Fotos originales de los clientes. Viven en storage/photos, fuera de la carpeta pública,
 * y se borran cuando el local confirma que ya imprimió el pedido.
 */
final class PhotoStorage
{
    public const DIR = ROOT . '/storage/photos';
    private const CART_DAYS = 7;
    private const MAX_BYTES = 40 * 1024 * 1024;
    private const THUMB_MAX_BYTES = 512 * 1024;
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'image/heic' => 'heic', 'image/heif' => 'heif', 'image/tiff' => 'tif',
    ];

    public function __construct(private Database $db)
    {
    }

    /** Lo máximo que acepta el servidor por foto. */
    public static function maxBytes(): int
    {
        return min(self::MAX_BYTES, ini_bytes('upload_max_filesize'), ini_bytes('post_max_size') - self::THUMB_MAX_BYTES);
    }

    /** Guarda el original y la miniatura que armó el navegador. Devuelve el identificador de la foto. */
    public function store(array $file, ?array $thumb): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $tooBig = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            throw new HttpException($tooBig ? 413 : 400, $tooBig ? 'La foto es demasiado pesada.' : 'La foto no llegó completa. Probá de nuevo.');
        }
        if ($file['size'] > self::maxBytes()) {
            throw new HttpException(413, 'La foto es demasiado pesada: el máximo es ' . file_size(self::maxBytes()) . '.');
        }
        // El tipo sale del contenido del archivo, no de su nombre.
        $extension = self::EXTENSIONS[mime_content_type($file['tmp_name'])] ?? null;
        if ($extension === null) {
            throw new HttpException(415, 'Ese archivo no es una foto que podamos imprimir. Usá JPG, PNG o HEIC.');
        }

        $token = bin2hex(random_bytes(16));
        $folder = date('Y-m');
        if (!is_dir(self::DIR . "/$folder") && !mkdir(self::DIR . "/$folder", 0755, true) && !is_dir(self::DIR . "/$folder")) {
            throw new \RuntimeException('No se pudo crear la carpeta de fotos.');
        }
        $path = "$folder/$token.$extension";
        if (!move_uploaded_file($file['tmp_name'], self::DIR . "/$path")) {
            throw new \RuntimeException('No se pudo guardar la foto.');
        }

        $this->db->insert('photos', [
            'token' => $token,
            'original_name' => self::cleanName($file['name']),
            'path' => $path,
            'has_thumb' => $thumb !== null && $this->storeThumb($thumb, $path),
            'size_bytes' => $file['size'],
        ]);
        return $token;
    }

    /** @return array[] Las fotos de esos identificadores que siguen en un carrito, por token. */
    public function loose(array $tokens): array
    {
        $tokens = array_values(array_unique(array_filter($tokens, static fn ($t) => is_string($t) && preg_match('/^[a-f0-9]{32}$/', $t))));
        $found = [];
        foreach (array_chunk($tokens, 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $found += array_column($this->db->all("SELECT * FROM photos WHERE order_item_id IS NULL AND token IN ($marks)", $chunk), null, 'token');
        }
        return $found;
    }

    /** Asigna una foto a un renglón de un pedido. Falla si otro pedido ya la tomó. */
    public function claim(string $token, int $orderItemId, int $copies): void
    {
        $claimed = $this->db->run(
            'UPDATE photos SET order_item_id = ?, copies = ? WHERE token = ? AND order_item_id IS NULL',
            [$orderItemId, $copies, $token]
        );
        if ($claimed !== 1) {
            throw new HttpException(409, 'Una de las fotos ya se usó en otro pedido. Volvé al carrito y revisalas.');
        }
    }

    public function byToken(string $token): ?array
    {
        return $this->db->one('SELECT * FROM photos WHERE token = ?', [$token]);
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM photos WHERE id = ?', [$id]);
    }

    /** @return array<int, array[]> Fotos de un pedido, agrupadas por renglón. */
    public function forOrder(int $orderId): array
    {
        $rows = $this->db->all(
            'SELECT ph.* FROM photos ph JOIN order_items i ON i.id = ph.order_item_id WHERE i.order_id = ? ORDER BY ph.copies = 0, ph.id',
            [$orderId]
        );
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['order_item_id']][] = $row;
        }
        return $groups;
    }

    /** Borra los originales y las miniaturas de un pedido. Devuelve cuántas fotos eran. */
    public function deleteForOrder(int $orderId): int
    {
        return $this->delete($this->db->all(
            'SELECT ph.* FROM photos ph JOIN order_items i ON i.id = ph.order_item_id WHERE i.order_id = ?',
            [$orderId]
        ));
    }

    /** Borra las fotos que quedaron en carritos sin terminar. */
    public function deleteAbandoned(): int
    {
        return $this->delete($this->db->all(
            'SELECT * FROM photos WHERE order_item_id IS NULL AND created_at < NOW() - INTERVAL ' . self::CART_DAYS . ' DAY LIMIT 500'
        ));
    }

    public function usedBytes(): int
    {
        return (int) $this->db->value('SELECT COALESCE(SUM(size_bytes), 0) FROM photos');
    }

    public static function originalPath(array $photo): string
    {
        return self::DIR . '/' . $photo['path'];
    }

    public static function thumbPath(array $photo): string
    {
        return self::DIR . '/' . $photo['path'] . '.thumb.jpg';
    }

    private function delete(array $photos): int
    {
        foreach ($photos as $photo) {
            foreach ([self::originalPath($photo), self::thumbPath($photo)] as $file) {
                if (is_file($file) && !unlink($file)) {
                    throw new \RuntimeException("No se pudo borrar $file");
                }
            }
            $this->db->run('DELETE FROM photos WHERE id = ?', [$photo['id']]);
        }
        return count($photos);
    }

    /** La miniatura se vuelve a guardar desde cero: así solo puede ser una imagen chica. */
    private function storeThumb(array $thumb, string $path): bool
    {
        if ($thumb['error'] !== UPLOAD_ERR_OK || $thumb['size'] > self::THUMB_MAX_BYTES) {
            return false;
        }
        $size = getimagesize($thumb['tmp_name']);
        if (!$size || $size[2] !== IMAGETYPE_JPEG || max($size[0], $size[1]) > 1000) {
            return false;
        }
        $image = imagecreatefromjpeg($thumb['tmp_name']);
        return $image && imagejpeg($image, self::DIR . "/$path.thumb.jpg", 78);
    }

    private static function cleanName(string $name): string
    {
        $name = (string) preg_replace('/[\x00-\x1F\/\\\\:*?"<>|]+/u', '-', mb_scrub($name));
        return mb_substr(trim($name, ' .-') ?: 'foto', 0, 150);
    }
}
