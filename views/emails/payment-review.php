<?php /** @var array $order @var string $text */ ?>
<?= $this->partial('emails/_title', ['icon' => 'warning-circle', 'tone' => 'warn', 'title' => "Revisá el pago del pedido {$order['number']}", 'lead' => $text]) ?>
<?= $this->partial('emails/_button', ['href' => absolute_url("/admin/pedidos/{$order['id']}"), 'label' => 'Abrir en el panel']) ?>
