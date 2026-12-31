<?php
/* Arma un Excel y un PDF con pedidos inventados y controla que sean válidos. No usa la base para los pedidos.
   Uso: php -d extension=zip tests/exportar.php [carpeta donde guardarlos] */
declare(strict_types=1);

$container = require dirname(__DIR__) . '/src/bootstrap.php';

use App\Services\OrderExport;
use App\Services\OrderStatus;

$order = static fn (int $i): array => [
    'number' => 'FE-' . (1000 + $i), 'created_at' => '2026-12-31 18:05:00', 'state' => OrderStatus::cases()[$i % 6], 'first_name' => 'María', 'last_name' => 'Núñez Ibáñez',
    'dni' => '01234567', 'phone' => '02901 15-555555', 'email' => 'maria@example.com', 'is_pickup' => $i % 3 ? 1 : 0, 'shipping_name' => $i % 3 ? 'Retiro en sucursal' : 'Tolhuin',
    'address' => 'Kuanip 1', 'city' => 'Tolhuin', 'zip' => '9412', 'province' => 'Tierra del Fuego', 'is_urgent' => $i % 4 ? 0 : 1, 'units' => 15,
    'payment_method' => ['mercadopago', 'transferencia', 'local'][$i % 3], 'paid_at' => $i % 2 ? '2026-12-31 19:44:00' : null, 'total' => 52950 + $i, 'internal_note' => $i === 1 ? '=1+1 <b>&"' : '',
    'items' => [
        ['quantity' => 12, 'name' => 'Foto tipo Polaroid', 'details' => 'Lustre, con marco blanco'],
        ['quantity' => 1, 'name' => 'Taza personalizada (mágica)', 'details' => 'Blanca, diseño Foto completa, con el texto “ZOMBIES”'],
        ...($i === 7 ? array_fill(0, 60, ['quantity' => 2, 'name' => 'Álbum para fotos', 'details' => '10×15']) : []),
    ],
];
$orders = array_map($order, range(1, 40));
$export = $container->get(OrderExport::class);
$failures = 0;
$check = static function (string $what, bool $isOk) use (&$failures): void {
    if (!$isOk) {
        echo "MAL: $what\n";
        $failures++;
    }
};

$excel = $export->excel($orders);
$zip = new ZipArchive();
$check('el Excel se abre', $zip->open($excel) === true);
for ($i = 0; $i < $zip->numFiles; $i++) {
    $check('XML válido: ' . $zip->getNameIndex($i), @simplexml_load_string((string) $zip->getFromIndex($i)) !== false);
}
$sheet = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
$zip->close();
$check('un renglón por pedido y el título', count($sheet->sheetData->row) === 41);
$cells = [];
foreach ($sheet->sheetData->row[1]->c as $cell) {
    $cells[substr((string) $cell['r'], 0, 1)] = $cell;
}
$check('el DNI conserva el cero', (string) $cells['E']->is->t === '01234567');
$check('el total es un número', (string) $cells['N']->v === '52951');
$check('la fecha es una fecha', abs((float) $cells['B']->v - 46387.753472) < 0.0001);
$check('una fórmula queda como texto', (string) $cells['O']['t'] === 'inlineStr' && (string) $cells['O']->is->t === '=1+1 <b>&"');

$pdf = $export->pdf($orders, 'Todos los pedidos');
$bytes = (string) file_get_contents($pdf);
preg_match('/startxref\n(\d+)/', $bytes, $start);
$check('el PDF está completo', str_starts_with($bytes, '%PDF-') && substr($bytes, (int) ($start[1] ?? 0), 4) === 'xref');
$check('el PDF tiene varias hojas', substr_count($bytes, '/Type /Page ') > 2);

if (isset($argv[1])) {
    copy($excel, "$argv[1]/prueba.xlsx");
    copy($pdf, "$argv[1]/prueba.pdf");
}
unlink($excel);
unlink($pdf);
echo $failures ? "$failures con problemas.\n" : "Todo bien: Excel y PDF.\n";
exit($failures ? 1 : 0);
