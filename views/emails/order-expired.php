<?php /** Se canceló solo por falta de pago. @var array $order @var string $message */ ?>
<?= $this->partial('emails/_title', ['icon' => 'x-circle', 'tone' => 'off', 'title' => 'Cancelamos tu pedido', 'lead' => $message]) ?>
<p style="margin:0 0 6px;text-align:center">Pedido <b><?= e($order['number']) ?></b></p>
<?= $this->partial('emails/_button', ['href' => absolute_url('/'), 'label' => 'Hacer otro pedido']) ?>
<?= $this->partial('emails/_question', ['order' => $order, 'question' => '¿Ya lo habías pagado?']) ?>
