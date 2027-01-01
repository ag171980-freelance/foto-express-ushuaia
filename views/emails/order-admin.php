<?php /** @var array $order */ ?>
<?= $this->partial('emails/_title', ['icon' => $order['paid_at'] ? 'check' : 'hourglass-medium', 'tone' => $order['paid_at'] ? 'ok' : '', 'title' => "Pedido nuevo {$order['number']}", 'lead' => $order['paid_at'] ? 'Ya está pago: se puede imprimir.' : 'Todavía falta cobrarlo.']) ?>
<p style="margin:0">
  <b><?= e("{$order['first_name']} {$order['last_name']}") ?></b><br>
  <?= e($order['phone']) ?><?= $order['email'] ? '<br>' . e($order['email']) : '' ?><br>
  Pago: <?= e(App\Services\PaymentMethods::NAMES[$order['payment_method']]) ?>
  <?= $order['is_urgent'] ? '<br><b>Retiro urgente</b>' : '' ?>
</p>
<?= $this->partial('emails/_order', ['order' => $order]) ?>
<?= $this->partial('emails/_button', ['href' => absolute_url("/admin/pedidos/{$order['id']}"), 'label' => 'Abrir en el panel']) ?>
