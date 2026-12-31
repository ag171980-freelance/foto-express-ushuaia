<?php
/* Controla las cuentas del pedido y que PHP y JavaScript den el mismo total.
   Uso: php tests/precios.php (necesita Node) */
declare(strict_types=1);

require dirname(__DIR__) . '/src/Services/PriceCalculator.php';

use App\Services\PriceCalculator;

$failures = 0;
function same(string $name, mixed $expected, mixed $actual): void
{
    global $failures;
    if ($expected !== $actual) {
        $failures++;
        echo "FALLA: $name. Esperado " . json_encode($expected) . ', dio ' . json_encode($actual) . "\n";
    }
}

$tiers = [['min_qty' => 50, 'percent' => 10], ['min_qty' => 100, 'percent' => 15], ['min_qty' => 200, 'percent' => 20]];
$line = static fn (string $product, int $unit, int $qty, bool $discount = true, bool $skipsMinimum = false): array
    => ['group' => $product, 'unit' => $unit, 'qty' => $qty, 'hasVolumeDiscount' => $discount, 'skipsMinimum' => $skipsMinimum];

/* ---------- Casos hechos a mano ---------- */
$r = PriceCalculator::calculate([$line('a', 1000, 49)], $tiers, 8000);
same('49 copias, sin descuento', 49000, $r['total']);
$r = PriceCalculator::calculate([$line('a', 1000, 50)], $tiers, 8000);
same('50 copias, 10%', 45000, $r['total']);
$r = PriceCalculator::calculate([$line('a', 1000, 30), $line('a', 1000, 20)], $tiers, 8000);
same('el descuento suma renglones del mismo tamaño', 45000, $r['total']);
$r = PriceCalculator::calculate([$line('a', 1000, 30), $line('b', 1000, 20)], $tiers, 8000);
same('tamaños distintos no se suman', 50000, $r['total']);
$r = PriceCalculator::calculate([$line('a', 1000, 60, false)], $tiers, 8000);
same('un tamaño sin descuento no lo recibe', 60000, $r['total']);
$r = PriceCalculator::calculate([$line('a', 1000, 3)], $tiers, 8000, shipping: 5000);
same('compra mínima más envío', [5000, 13000], [$r['minimumAdjustment'], $r['total']]);
$r = PriceCalculator::calculate([$line('a', 1000, 100)], $tiers, 8000, couponPercent: 10, urgent: 8000);
same('el cupón va después del descuento', [15000, 8500, 84500], [$r['volumeDiscount'], $r['couponDiscount'], $r['total']]);
$r = PriceCalculator::calculate([$line('a', 8000, 1, false, true)], $tiers, 10000);
same('fuera del mínimo: se cobra su precio', [0, 8000], [$r['minimumAdjustment'], $r['total']]);
$r = PriceCalculator::calculate([$line('a', 8000, 1, false, true), $line('b', 2500, 1)], $tiers, 10000);
same('fuera del mínimo: no suma para llegar', [7500, 18000], [$r['minimumAdjustment'], $r['total']]);
same('sin productos, total 0', 0, PriceCalculator::calculate([], $tiers, 8000)['total']);

/* ---------- 3000 carritos al azar contra pricing.js ---------- */
mt_srand(715);
$cases = [];
for ($i = 0; $i < 3000; $i++) {
    $lines = [];
    for ($n = mt_rand(1, 5); $n > 0; $n--) {
        $lines[] = $line('p' . mt_rand(1, 3), mt_rand(1, 40000), mt_rand(1, 150), (bool) mt_rand(0, 1), mt_rand(0, 2) === 0);
    }
    $cases[] = ['lines' => $lines, 'min' => mt_rand(0, 20000), 'coupon' => mt_rand(0, 40), 'shipping' => mt_rand(0, 9000), 'urgent' => mt_rand(0, 1) * 8000];
}
$script = 'import { calculate } from ' . json_encode('data:text/javascript;base64,' . base64_encode((string) file_get_contents(dirname(__DIR__) . '/public/assets/js/core/pricing.js'))) . ';
    import { readFileSync } from "node:fs";
    const { cases, tiers } = JSON.parse(readFileSync(0));
    console.log(JSON.stringify(cases.map((c) => calculate(
      c.lines.map((l) => ({ group: l.group, unit: l.unit, qty: l.qty, discount: l.hasVolumeDiscount, skipsMinimum: l.skipsMinimum })),
      { tiers: tiers.map((t) => ({ min: t.min_qty, percent: t.percent })), minOrder: c.min, couponPercent: c.coupon, shipping: c.shipping, urgent: c.urgent },
    ).total)));';
$process = proc_open(['node', '--input-type=module', '-e', $script], [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);
fwrite($pipes[0], json_encode(['cases' => $cases, 'tiers' => $tiers]));
fclose($pipes[0]);
$totals = json_decode((string) stream_get_contents($pipes[1]), true);
if (proc_close($process) !== 0 || !is_array($totals)) {
    exit("FALLA: no se pudo ejecutar pricing.js\n");
}
foreach ($cases as $i => $c) {
    $php = PriceCalculator::calculate($c['lines'], $tiers, $c['min'], $c['coupon'], $c['shipping'], $c['urgent'])['total'];
    same("carrito al azar $i: PHP y JavaScript", $php, $totals[$i]);
}

echo $failures ? "$failures fallas\n" : "Todo bien: 10 casos y 3000 carritos al azar.\n";
exit($failures ? 1 : 0);
