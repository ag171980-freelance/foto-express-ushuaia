<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Imágenes de los mails: el logo y los íconos. Viajan adentro del mail, así se ven aunque el correo no baje imágenes de internet.
 * Son PNG porque los correos no muestran SVG ni fuentes de íconos. Los dibujos, en blanco, están en views/emails/icons.
 */
final class EmailImages
{
    private const SCALE = 2;      // el doble de lo que se muestra, para pantallas de alta densidad
    private const SMOOTH = 4;     // GD no suaviza los círculos: se dibujan más grandes y se achican
    private const LOGO_SIZE = 48;

    /** @var array<string, array{0: string, 1: string}> Contenido y tipo de las que usa el mail que se está armando. */
    private array $used = [];

    public function __construct(private Settings $settings)
    {
    }

    /** Las imágenes usadas desde la última vez que se pidieron. */
    public function take(): array
    {
        $used = $this->used;
        $this->used = [];
        return $used;
    }

    /** Dirección del logo, o vacío si el local no cargó uno. */
    public function logo(): string
    {
        $jpeg = Brand::logoJpeg((string) $this->settings->get('logo'), self::LOGO_SIZE * self::SCALE);
        return $jpeg === '' ? '' : $this->add('logo.jpg', $jpeg, 'image/jpeg');
    }

    /** Dirección de un ícono en un círculo. $halo es el color del aro de afuera; $border, el del borde. */
    public function icon(string $name, int $size, string $fill, string $ink, string $halo = '', string $border = ''): string
    {
        $key = "$name-" . substr(md5("$size$fill$ink$halo$border"), 0, 8) . '.png';
        return $this->add($key, $this->used[$key][0] ?? $this->draw($name, $size * self::SCALE, $fill, $ink, $halo, $border), 'image/png');
    }

    private function add(string $name, string $content, string $type): string
    {
        $this->used[$name] = [$content, $type];
        return "cid:$name";
    }

    private function draw(string $name, int $size, string $fill, string $ink, string $halo, string $border): string
    {
        $big = $size * self::SMOOTH;
        $circle = $this->canvas($big);
        $diameter = $big - 2;
        // El aro ocupa lugar siempre, así todos los círculos de una fila miden lo mismo.
        foreach ([[$halo, 1], [$border ?: $fill, 0.8], [$fill, $border ? 0.765 : 0.8]] as [$color, $part]) {
            if ($color !== '') {
                imagefilledellipse($circle, intdiv($big, 2), intdiv($big, 2), (int) ($diameter * $part), (int) ($diameter * $part), (int) imagecolorallocate($circle, ...self::rgb($color)));
            }
        }
        $image = $this->canvas($size);
        imagecopyresampled($image, $circle, 0, 0, 0, 0, $size, $size, $big, $big);

        $glyph = imagecreatefrompng(ROOT . "/views/emails/icons/$name.png");
        imagesavealpha($glyph, true);
        imagefilter($glyph, IMG_FILTER_COLORIZE, ...array_map(static fn (int $c): int => $c - 255, self::rgb($ink)));
        imagealphablending($image, true);
        $side = (int) round($size * 0.44);
        $offset = intdiv($size - $side, 2);
        imagecopyresampled($image, $glyph, $offset, $offset, 0, 0, $side, $side, imagesx($glyph), imagesy($glyph));

        ob_start();
        imagepng($image, null, 9);
        return (string) ob_get_clean();
    }

    private function canvas(int $size): \GdImage
    {
        $image = imagecreatetruecolor($size, $size);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 255, 255, 255, 127));
        return $image;
    }

    /** @return int[] */
    private static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }
}
