<?php
declare(strict_types=1);

namespace App\Services;

/** Imágenes del sitio subidas desde el panel. Las achica y las guarda en public/media. */
final class MediaUploader
{
    private const MAX_SIDE = 1600;
    private const MAX_PIXELS = 50_000_000;

    /** @return string Ruta dentro de public/, por ejemplo media/ab12.webp */
    public function store(array $file): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \DomainException('La imagen no se pudo subir. Puede ser demasiado pesada.');
        }
        $size = getimagesize($file['tmp_name']);
        $read = match ($size[2] ?? null) {
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG => 'imagecreatefrompng',
            IMAGETYPE_WEBP => 'imagecreatefromwebp',
            default => throw new \DomainException('Usá una imagen JPG, PNG o WebP.'),
        };
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new \DomainException('La imagen es demasiado grande: achicala antes de subirla.');
        }
        $image = $read($file['tmp_name']) ?: throw new \DomainException('No pudimos leer esa imagen.');
        if ($size[2] === IMAGETYPE_JPEG) {
            $image = $this->fixRotation($image, $file['tmp_name']);
        }
        imagepalettetotruecolor($image);
        $scale = self::MAX_SIDE / max(imagesx($image), imagesy($image));
        if ($scale < 1) {
            $image = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale));
        }
        imagesavealpha($image, true);

        $path = 'media/' . bin2hex(random_bytes(8)) . '.webp';
        if (!imagewebp($image, PUBLIC_DIR . "/$path", 84)) {
            throw new \RuntimeException('No se pudo guardar la imagen.');
        }
        return $path;
    }

    /** Borra solo lo que se subió desde el panel: las imágenes propias de la web quedan. */
    public function delete(string $path): void
    {
        if (preg_match('#^media/[a-f0-9]{16}\.webp$#', $path) && is_file(PUBLIC_DIR . "/$path")) {
            unlink(PUBLIC_DIR . "/$path");
        }
    }

    /** Los celulares guardan la foto acostada y anotan el giro aparte. */
    private function fixRotation(\GdImage $image, string $file): \GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
