<?php
/** Totales guardados de un pedido. @var array $order */
$rows = [
    ['Productos', (int) $order['subtotal'], ''],
    ['Descuento por cantidad', -(int) $order['volume_discount'], 'is-saving'],
    ["Cupón {$order['coupon_code']}", -(int) $order['coupon_discount'], 'is-saving'],
    ['Ajuste a compra mínima', (int) $order['minimum_adjustment'], 'is-adjust'],
    ['Retiro urgente', (int) $order['urgent_cost'], ''],
    ['Comisión del medio de pago', (int) $order['payment_fee'], ''],
];
?>
<div class="sum-mini">
  <?php foreach ($order['items'] as $item): ?>
    <div class="r"><span><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?><?= $item['details'] ? ', ' . e(lc_first($item['details'])) : '' ?></span><span><?= money((int) $item['total']) ?></span></div>
  <?php endforeach ?>
</div>
<dl class="sum-list">
  <?php foreach ($rows as [$label, $amount, $class]): ?>
    <?php if ($amount !== 0): ?><div class="sum-row <?= $class ?>"><dt><?= e($label) ?></dt><dd><?= $amount < 0 ? '- ' . money(-$amount) : money($amount) ?></dd></div><?php endif ?>
  <?php endforeach ?>
  <div class="sum-row"><dt>Envío</dt><dd><?= $order['shipping_cost'] ? money((int) $order['shipping_cost']) : 'Gratis' ?></dd></div>
  <div class="sum-row sum-total"><dt>Total</dt><dd><?= money((int) $order['total']) ?></dd></div>
</dl>
