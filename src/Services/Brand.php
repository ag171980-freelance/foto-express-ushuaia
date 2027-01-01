<?php
declare(strict_types=1);

namespace App\Services;

/** Colores e ícono que salen del color y las iniciales del local. */
final class Brand
{
    private const INK = '#19171c';
    private const WHITE = '#fcfcfd';

    /** Tinta o blanco: el que tenga más contraste sobre ese color. */
    public static function textOn(string $hex): string
    {
        $channels = array_map(static function (string $pair): float {
            $c = hexdec($pair) / 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));
        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        return ($luminance + 0.05) / 0.0585 >= 1.05 / ($luminance + 0.05) ? self::INK : self::WHITE;
    }

    /** El logo en JPEG, cuadrado y con fondo blanco. Vacío si no hay o no se puede leer. */
    public static function logoJpeg(string $path, int $size): string
    {
        $file = PUBLIC_DIR . '/' . $path;
        $source = $path !== '' && is_file($file) ? @imagecreatefromstring((string) file_get_contents($file)) : false;
        if (!$source) {
            return '';
        }
        $scale = $size / max(imagesx($source), imagesy($source));
        [$width, $height] = [(int) round(imagesx($source) * $scale), (int) round(imagesy($source) * $scale)];
        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, intdiv($size - $width, 2), intdiv($size - $height, 2), 0, 0, $width, $height, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($canvas, null, 90);
        return (string) ob_get_clean();
    }

    public static function faviconDataUri(string $initials, string $color, string $textColor): string
    {
        return 'data:image/svg+xml,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="10" fill="' . $color . '"/>'
            . '<text x="20" y="27" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="18" fill="' . $textColor . '">'
            . e($initials) . '</text></svg>'
        );
    }
}
