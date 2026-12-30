<?php
/** Totales guardados de un pedido. @var array $order @var bool $showTotal false si el total ya está a la vista @var bool $showItems false si las fotos y sus precios ya están a la vista @var bool $canCopy botón para copiar el total */
$showItems ??= true;
$rows = [
    ['Productos', $showItems && count($order['items']) > 1 ? (int) $order['subtotal'] : 0, ''],   // con uno solo repetiría la línea de arriba
    ['Descuento por cantidad', -(int) $order['volume_discount'], 'is-saving'],
    ["Cupón {$order['coupon_code']}", -(int) $order['coupon_discount'], 'is-saving'],
    ['Ajuste a compra mínima', (int) $order['minimum_adjustment'], 'is-adjust'],
    ['Retiro urgente', (int) $order['urgent_cost'], ''],
    ['Comisión del medio de pago', (int) $order['payment_fee'], ''],
];
?>
<?php if ($showItems): ?>
<div class="sum-mini">
  <?php foreach ($order['items'] as $item): ?>
    <div class="r"><span><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?><?= $item['details'] ? ', ' . e(lc_first($item['details'])) : '' ?></span><span><?= money((int) $item['unit_price'] * (int) $item['quantity']) ?></span></div>
  <?php endforeach ?>
</div>
<?php endif ?>
<dl class="sum-list">
  <?php foreach ($rows as [$label, $amount, $class]): ?>
    <?php if ($amount !== 0): ?><div class="sum-row <?= $class ?>"><dt><?= e($label) ?></dt><dd><?= $amount < 0 ? '- ' . money(-$amount) : money($amount) ?></dd></div><?php endif ?>
  <?php endforeach ?>
  <?php if ($order['is_pickup']): ?>
    <?php if ($showItems): ?><div class="sum-row"><dt>Entrega</dt><dd><?= e($order['shipping_name']) ?></dd></div><?php endif ?>
  <?php else: ?>
    <div class="sum-row"><dt>Envío</dt><dd><?= money((int) $order['shipping_cost']) ?></dd></div>
  <?php endif ?>
  <?php if ($showTotal ?? true): ?><div class="sum-row sum-total"><dt>Total</dt><dd><?= money((int) $order['total']) ?><?php if ($canCopy ?? false): ?><button class="icon-btn copy-btn" type="button" data-copy="<?= (int) $order['total'] ?>" aria-label="Copiar el total"><?= icon('copy') ?></button><?php endif ?></dd></div><?php endif ?>
</dl>
