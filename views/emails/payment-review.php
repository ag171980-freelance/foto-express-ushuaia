<?php /** @var array $order @var string $text */ ?>
<h1 style="font-size:22px;margin:0 0 12px">Revisá el pago del pedido <?= e($order['number']) ?></h1>
<p><?= e($text) ?></p>
<p><a href="<?= e(absolute_url("/admin/pedidos/{$order['id']}")) ?>" style="color:#19171c;font-weight:bold">Abrir en el panel</a></p>
