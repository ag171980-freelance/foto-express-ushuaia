<?php /** @var array $order */ ?>
<h1 style="font-size:22px;margin:0 0 12px">Pedido nuevo <?= e($order['number']) ?></h1>
<p>
  <b><?= e("{$order['first_name']} {$order['last_name']}") ?></b><br>
  <?= e($order['phone']) ?><?= $order['email'] ? '<br>' . e($order['email']) : '' ?><br>
  Pago: <?= e(App\Services\PaymentMethods::NAMES[$order['payment_method']]) ?>
  <?= $order['paid_at'] ? '(ya está pago)' : '(falta cobrar)' ?>
  <?= $order['is_urgent'] ? '<br><b>Retiro urgente</b>' : '' ?>
</p>
<?= $this->partial('emails/_order', ['order' => $order]) ?>
<p><a href="<?= e(absolute_url("/admin/pedidos/{$order['id']}")) ?>" style="color:#19171c;font-weight:bold">Abrir en el panel</a></p>
