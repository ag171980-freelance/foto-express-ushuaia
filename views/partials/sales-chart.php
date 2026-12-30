<?php
/** Columnas de ventas, con el detalle al pasar el mouse y los mismos números en una tabla.
 *  @var string $title @var array $timeline Renglones con label, count y total */
$max = max(array_column($timeline, 'total'));
// El eje termina en un número redondo: 1, 2, 4, 5 u 8 por una potencia de diez.
$power = 10 ** floor(log10($max));
$top = $power * 10;
foreach ([1, 2, 4, 5, 8] as $step) {
    if ($step * $power >= $max) {
        $top = $step * $power;
        break;
    }
}
$count = count($timeline);
$labelEvery = (int) ceil($count / 7);
?>
<section class="panel sales-chart">
  <h2><?= e($title) ?></h2>
  <div class="chart" aria-hidden="true">
    <?php foreach ([1, .5, 0] as $level): ?><span class="chart-line" style="--at: <?= $level ?>"><span><?= money($top * $level) ?></span></span><?php endforeach ?>
    <div class="chart-bars">
      <?php foreach ($timeline as $i => $row): ?>
        <div class="chart-col<?= $i >= $count / 2 ? ' is-right' : '' ?>">
          <?php if ($row['total']): ?><span class="chart-bar" style="--size: <?= round($row['total'] / $top, 4) ?>"></span><?php endif ?>
          <?php if ($i % $labelEvery === 0): ?><span class="chart-label"><?= e($row['label']) ?></span><?php endif ?>
          <span class="chart-tip"><b><?= money($row['total']) ?></b><?= e($row['label']) ?> · <?= plural($row['count'], 'venta', 'ventas') ?></span>
        </div>
      <?php endforeach ?>
    </div>
  </div>
  <details>
    <summary>Ver los números</summary>
    <div><table class="admin-table">
      <thead><tr><th>Fecha</th><th class="num">Ventas</th><th class="num">Total</th></tr></thead>
      <tbody><?php foreach ($timeline as $row): ?><?php if ($row['count']): ?><tr><td><?= e($row['label']) ?></td><td class="num"><?= $row['count'] ?></td><td class="num"><?= money($row['total']) ?></td></tr><?php endif ?><?php endforeach ?></tbody>
    </table></div>
  </details>
</section>
