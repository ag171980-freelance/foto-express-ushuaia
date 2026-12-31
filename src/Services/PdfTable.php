<?php
declare(strict_types=1);

namespace App\Services;

/** Tabla en PDF, A4 apaisada, con encabezado en cada hoja. Usa Helvetica, que ya viene en todos los lectores. */
final class PdfTable
{
    private const WIDTH = 842;
    private const HEIGHT = 595;
    private const MARGIN = 28;
    private const SIZE = 8;
    private const LINE = 10.5;
    private const PADDING = 5;
    private const MAX_LINES = 40;   // un renglón más alto no entraría en la hoja
    /** Ancho de cada letra de Helvetica, del código 32 al 126. */
    private const LETTERS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** @var string[] Dibujo de cada hoja */
    private array $pages = [];
    private float $y = 0;

    /**
     * @param array<int, array{0: string, 1: float, 2?: bool}> $columns Título, ancho y si va alineada a la derecha. Los anchos suman 786.
     * @param string $logo JPEG, o vacío
     */
    public function __construct(private string $title, private string $subtitle, private array $columns, private string $logo = '')
    {
    }

    /** @param string[][] $rows */
    public function build(array $rows): string
    {
        $this->addPage();
        foreach ($rows as $row) {
            $cells = [];
            foreach ($this->columns as $i => [, $width]) {
                $cells[] = $this->wrap(self::encode($row[$i]), $width - 2 * self::PADDING);
            }
            $height = max(array_map('count', $cells)) * self::LINE + 7;
            if ($this->y - $height < self::MARGIN + 14) {
                $this->addPage();
            }
            $this->row($cells, $height);
        }
        return $this->output();
    }

    private function addPage(): void
    {
        $this->pages[] = '';
        $top = self::HEIGHT - self::MARGIN;
        $x = self::MARGIN;
        if ($this->logo !== '') {
            $this->draw(sprintf('q 40 0 0 40 %.2F %.2F cm /Logo Do Q', $x, $top - 40));
            $x += 50;
        }
        $this->text($x, $top - 17, self::encode($this->title), 14, true);
        $this->text($x, $top - 32, self::encode($this->subtitle), 9);
        $this->y = $top - 52;
        $this->draw(sprintf('0.93 g %.2F %.2F %.2F 18 re f 0 g', self::MARGIN, $this->y - 18, self::WIDTH - 2 * self::MARGIN));
        $this->row(array_map(static fn ($column) => [self::encode($column[0])], $this->columns), 18, true);
    }

    /** @param string[][] $cells Renglones de cada celda */
    private function row(array $cells, float $height, bool $bold = false): void
    {
        $x = self::MARGIN;
        foreach ($this->columns as $i => $column) {
            foreach ($cells[$i] as $n => $line) {
                $left = ($column[2] ?? false) ? $x + $column[1] - self::PADDING - self::measure($line) : $x + self::PADDING;
                $this->text($left, $this->y - 11.5 - $n * self::LINE, $line, self::SIZE, $bold);
            }
            $x += $column[1];
        }
        $this->y -= $height;
        $this->draw(sprintf('0.85 G 0.5 w %.2F %.2F m %.2F %.2F l S', self::MARGIN, $this->y, self::WIDTH - self::MARGIN, $this->y));
    }

    /** @return string[] */
    private function wrap(string $text, float $width): array
    {
        $lines = [];
        foreach (explode("\n", $text) as $paragraph) {
            $line = '';
            foreach (explode(' ', $paragraph) as $word) {
                $next = $line === '' ? $word : "$line $word";
                if (self::measure($next) <= $width) {
                    $line = $next;
                    continue;
                }
                if ($line !== '') {
                    $lines[] = $line;
                }
                while (self::measure($word) > $width) {   // una palabra más ancha que la columna
                    $cut = strlen($word) - 1;
                    while ($cut > 1 && self::measure(substr($word, 0, $cut)) > $width) {
                        $cut--;
                    }
                    if ($cut < 1) {
                        break;
                    }
                    $lines[] = substr($word, 0, $cut);
                    $word = substr($word, $cut);
                }
                $line = $word;
            }
            $lines[] = $line;
        }
        return count($lines) > self::MAX_LINES ? [...array_slice($lines, 0, self::MAX_LINES - 1), '...'] : $lines;
    }

    private static function measure(string $text): float
    {
        $units = 0;
        // Una letra con acento mide lo mismo que sin acento.
        $plain = strtr($text, self::encode('áéíóúüñÁÉÍÓÚÜÑ×'), 'aeiouunAEIOUUN+');
        foreach (count_chars($plain, 1) as $code => $times) {
            $units += (self::LETTERS[$code - 32] ?? 556) * $times;
        }
        return $units * self::SIZE / 1000;
    }

    private static function encode(string $text): string
    {
        return mb_convert_encoding(str_replace(["\u{00A0}", "\r", "\t"], [' ', '', ' '], $text), 'Windows-1252', 'UTF-8');
    }

    private function text(float $x, float $y, string $text, float $size, bool $bold = false): void
    {
        $this->draw(sprintf('BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET', $bold ? 'Bold' : 'Regular', $size, $x, $y, addcslashes($text, '\\()')));
    }

    private function draw(string $command): void
    {
        $this->pages[array_key_last($this->pages)] .= "$command\n";
    }

    private function output(): string
    {
        $count = count($this->pages);
        $font = static fn (string $name): string => "<< /Type /Font /Subtype /Type1 /BaseFont /$name /Encoding /WinAnsiEncoding >>";
        $stream = static fn (string $data, string $head): string => "<< $head /Length " . strlen($data) . " >>\nstream\n$data\nendstream";
        $kids = implode(' ', array_map(static fn ($i) => (6 + 2 * $i) . ' 0 R', array_keys($this->pages)));
        $hasLogo = $this->logo !== '';
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => "<< /Type /Pages /Kids [$kids] /Count $count /MediaBox [0 0 " . self::WIDTH . ' ' . self::HEIGHT . '] /Resources << /Font << /Regular 3 0 R /Bold 4 0 R >>'
                . ($hasLogo ? ' /XObject << /Logo 5 0 R >>' : '') . ' >> >>',
            3 => $font('Helvetica'),
            4 => $font('Helvetica-Bold'),
            5 => 'null',
        ];
        if ($hasLogo) {
            [$width, $height] = getimagesizefromstring($this->logo);
            $objects[5] = $stream($this->logo, "/Type /XObject /Subtype /Image /Width $width /Height $height /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode");
        }
        foreach ($this->pages as $i => $content) {
            $number = self::encode('Página ' . ($i + 1) . " de $count");
            $content .= sprintf('BT /Regular 8 Tf %.2F %.2F Td (%s) Tj ET', self::WIDTH - self::MARGIN - self::measure($number), self::MARGIN - 6, $number);
            $objects[6 + 2 * $i] = '<< /Type /Page /Parent 2 0 R /Contents ' . (7 + 2 * $i) . ' 0 R >>';
            $objects[7 + 2 * $i] = $stream((string) gzcompress($content), '/Filter /FlateDecode');
        }
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $index = '';
        foreach ($objects as $n => $object) {
            $index .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$n 0 obj\n$object\nendobj\n";
        }
        $size = count($objects) + 1;
        $start = strlen($pdf);
        return $pdf . "xref\n0 $size\n0000000000 65535 f \n{$index}trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$start\n%%EOF\n";
    }
}
