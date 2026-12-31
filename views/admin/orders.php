<?php
/** @var array $orders @var int $total @var int $pages @var int $page @var string $status @var string $text @var array $counts @var int $usedBytes @var array<int, string> $toReview Pedidos con un pago para revisar */
use App\Services\OrderStatus;

$open = array_sum(array_diff_key($counts, ['entregado' => 0, 'cancelado' => 0]));
$tabs = ['abiertos' => ['Abiertos', $open]];
foreach (OrderStatus::cases() as $case) {
    $tabs[$case->value] = [$case->label(), $counts[$case->value] ?? 0];
}
$tabs['todos'] = ['Todos', array_sum($counts)];
$export = '?' . http_build_query($text !== '' ? ['buscar' => $text] : ['estado' => $status]);
?>
<div class="admin-head">
  <h1>Pedidos</h1>
  <div class="admin-badges">
    <?php if ($orders): ?>
      <a class="btn btn-ghost btn-sm" data-download aria-label="Exportar a Excel" href="<?= e(url("/admin/exportar/excel$export")) ?>"><?= icon('file-xls') ?><span><span class="wide-only">Exportar a </span>Excel</span></a>
      <a class="btn btn-ghost btn-sm" data-download aria-label="Exportar a PDF" href="<?= e(url("/admin/exportar/pdf$export")) ?>"><?= icon('file-pdf') ?><span><span class="wide-only">Exportar a </span>PDF</span></a>
    <?php endif ?>
  </div>
</div>

<?php if ($toReview): ?>
  <p class="admin-flash is-error" role="status"><?= icon('warning-circle') ?> Hay pagos para revisar: <?= implode(', ', array_map(static fn ($id, $number) => '<a href="' . url("/admin/pedidos/$id") . '">' . e($number) . '</a>', array_keys($toReview), $toReview)) ?>.</p>
<?php endif ?>

<nav class="admin-tabs" aria-label="Filtrar por estado">
  <?php foreach ($tabs as $key => [$label, $count]): ?>
    <a href="<?= url("/admin?estado=$key") ?>"<?= $key === $status ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span><?= $count ?></span></a>
  <?php endforeach ?>
</nav>

<form class="admin-search" method="get" action="<?= url('/admin') ?>" role="search">
  <label class="sr-only" for="buscar">Buscar pedidos</label>
  <input class="input" id="buscar" name="buscar" type="search" value="<?= e($text) ?>" placeholder="Número, nombre, teléfono, correo o DNI">
  <button class="btn btn-ghost" type="submit">Buscar</button>
</form>

<p class="muted"><?= icon('hard-drives') ?> Las fotos guardadas ocupan <?= file_size($usedBytes) ?></p>

<?php if ($orders): ?>
  <div class="table-wrap">
    <table class="admin-table is-stack">
      <thead><tr><th>Pedido</th><th>Cliente</th><th>Estado</th><th>Entrega</th><th>Unidades</th><th class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td><a class="row-link" href="<?= url("/admin/pedidos/{$order['id']}") ?>"><?= e($order['number']) ?></a><small><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></small></td>
            <td data-label="Cliente"><?= e("{$order['first_name']} {$order['last_name']}") ?><small><?= e($order['phone']) ?></small></td>
            <td data-label="Estado"><span class="badge oc-status <?= $order['state']->tone() ?>"><?= icon($order['state']->icon()) ?><?= e($order['state']->label()) ?></span></td>
            <td data-label="Entrega"><?= $order['is_pickup'] ? 'Retiro' : 'Envío' ?><?php if ($order['is_urgent']): ?> <span class="badge badge-ink">Urgente</span><?php endif ?></td>
            <td data-label="Unidades"><?= (int) $order['units'] ?></td>
            <td class="num" data-label="Total"><?= money((int) $order['total']) ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Páginas">
      <?php for ($n = 1; $n <= $pages; $n++): ?><a class="tb-btn pg-num" href="<?= e(url('/admin?' . http_build_query(['estado' => $status, 'buscar' => $text, 'pag' => $n]))) ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endfor ?>
    </nav>
  <?php endif ?>
<?php else: ?>
  <p class="panel muted"><?= $text !== '' ? 'No encontramos pedidos con esa búsqueda.' : 'No hay pedidos en este estado.' ?></p>
<?php endif ?>
