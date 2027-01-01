<?php
/** @var array $order */
$row = static fn (string $label, string $value, bool $bold = false): string => '<tr><td style="padding:6px 0' . ($bold ? ';font-weight:bold;font-size:18px;border-top:1px solid #e9e9ee' : '') . '">' . e($label) . '</td><td align="right" style="padding:6px 0;white-space:nowrap;vertical-align:top' . ($bold ? ';font-weight:bold;font-size:18px;border-top:1px solid #e9e9ee' : '') . '">' . e($value) . '</td></tr>';
$discount = (int) $order['volume_discount'] + (int) $order['coupon_discount'];
?>
<p style="margin:18px 0 0;font-size:14px;color:#5b5866">Pedido <b style="color:#19171c"><?= e($order['number']) ?></b></p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 16px;border-top:1px solid #e9e9ee">
  <?php foreach ($order['items'] as $item): ?><?= $row("{$item['quantity']} × {$item['name']}" . ($item['details'] ? ', ' . lc_first($item['details']) : ''), money((int) $item['unit_price'] * (int) $item['quantity'])) ?><?php endforeach ?>
  <?= $discount ? $row('Descuentos', '- ' . money($discount)) : '' ?>
  <?= $order['minimum_adjustment'] ? $row('Ajuste a compra mínima', money((int) $order['minimum_adjustment'])) : '' ?>
  <?= $order['urgent_cost'] ? $row('Retiro urgente', money((int) $order['urgent_cost'])) : '' ?>
  <?= $order['payment_fee'] ? $row('Comisión del medio de pago', money((int) $order['payment_fee'])) : '' ?>
  <?= $row($order['shipping_name'], $order['is_pickup'] ? '' : money((int) $order['shipping_cost'])) ?>
  <?= $row('Total', money((int) $order['total']), true) ?>
</table>
