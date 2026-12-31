<?php
/** @var App\Services\SalesPeriod $period @var array $summary @var array $pending @var array $timeline @var array $methods
 *  @var array $products @var array $sales @var int $pages @var int $page */
use App\Services\PaymentMethods;
use App\Services\SalesPeriod;

$link = static fn (array $query): string => e(url('/admin/ventas?' . http_build_query($query)));
?>
<div><h1>Ventas</h1><p class="muted">Pedidos cobrados, según el día en que se cobraron. No cuenta los cancelados.</p></div>

<nav class="admin-tabs" aria-label="Período">
  <?php foreach (SalesPeriod::PRESETS as $key => $label): ?>
    <a href="<?= $link(['periodo' => $key]) ?>"<?= $key === $period->preset ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach ?>
</nav>
<form class="sales-range" method="get">
  <div class="field"><label for="desde">Desde</label><input class="input" id="desde" name="desde" type="date" value="<?= $period->from->format('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
  <div class="field"><label for="hasta">Hasta</label><input class="input" id="hasta" name="hasta" type="date" value="<?= $period->to->format('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
  <button class="btn btn-ghost" type="submit">Ver fechas</button>
</form>

<dl class="sales-stats">
  <div class="panel"><dt>Total vendido</dt><dd><?= money($summary['total']) ?></dd></div>
  <div class="panel"><dt>Ventas</dt><dd><?= $summary['count'] ?></dd></div>
  <div class="panel"><dt>Promedio por venta</dt><dd><?= $summary['count'] ? money(round($summary['total'] / $summary['count'])) : '-' ?></dd></div>
  <div class="panel"><dt>Falta cobrar hoy</dt><dd><?= money($pending['total']) ?></dd><dd class="muted"><?= plural($pending['count'], 'pedido abierto', 'pedidos abiertos') ?></dd></div>
</dl>

<?php if (!$summary['count']): ?>
  <p class="panel muted">No hubo ventas en este período.</p>
<?php else: ?>
  <?php if (count($timeline) > 1): ?><?= $this->partial('partials/sales-chart', ['timeline' => $timeline, 'title' => $period->isMonthly() ? 'Ventas por mes' : 'Ventas por día']) ?><?php endif ?>

  <div class="sales-cols">
    <section class="admin-block">
      <h2>Productos más vendidos</h2>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Producto</th><th class="num">Unidades</th><th class="num">Importe</th></tr></thead>
          <tbody>
            <?php foreach ($products as $product): ?><tr><td><?= e($product['name']) ?></td><td class="num"><?= (int) $product['units'] ?></td><td class="num"><?= money((int) $product['total']) ?></td></tr><?php endforeach ?>
          </tbody>
        </table>
      </div>
      <p class="field-help">El importe es solo de los productos: no incluye envíos, recargos ni cupones.</p>
    </section>
    <section class="admin-block">
      <h2>Formas de pago</h2>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Forma</th><th class="num">Ventas</th><th class="num">Total</th></tr></thead>
          <tbody>
            <?php foreach ($methods as $method): ?><tr><td><?= e(PaymentMethods::NAMES[$method['payment_method']]) ?></td><td class="num"><?= (int) $method['count'] ?></td><td class="num"><?= money((int) $method['total']) ?></td></tr><?php endforeach ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <section class="admin-block sales-list">
    <h2>Detalle</h2>
    <div class="table-wrap">
      <table class="admin-table is-stack">
        <thead><tr><th>Pedido</th><th>Cobrado</th><th>Cliente</th><th>Forma de pago</th><th class="num">Total</th></tr></thead>
        <tbody>
          <?php foreach ($sales as $sale): ?>
            <tr>
              <td><?php if (admin_can(App\Services\Permission::Orders)): ?><a class="row-link" href="<?= url("/admin/pedidos/{$sale['id']}") ?>"><?= e($sale['number']) ?></a><?php else: ?><b><?= e($sale['number']) ?></b><?php endif ?></td>
              <td data-label="Cobrado"><?= date('d/m/Y H:i', strtotime($sale['paid_at'])) ?></td>
              <td data-label="Cliente"><?= e("{$sale['first_name']} {$sale['last_name']}") ?></td>
              <td data-label="Forma de pago"><?= e(PaymentMethods::NAMES[$sale['payment_method']]) ?></td>
              <td class="num" data-label="Total"><?= money((int) $sale['total']) ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Páginas">
        <?php for ($n = 1; $n <= $pages; $n++): ?><a class="tb-btn pg-num" href="<?= $link($period->query() + ['pag' => $n]) ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endfor ?>
      </nav>
    <?php endif ?>
  </section>
<?php endif ?>
