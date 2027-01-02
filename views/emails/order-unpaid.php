<?php /** Último aviso antes de cancelar. @var array $order @var string $message */ ?>
<?= $this->partial('emails/_steps', ['order' => $order]) ?>
<?= $this->partial('emails/_title', ['icon' => 'hourglass-medium', 'title' => 'Tu pedido sigue sin pagar', 'lead' => $message]) ?>
<?= $this->partial('emails/_button', ['href' => absolute_url("/pedido/{$order['token']}"), 'label' => 'Pagar mi pedido']) ?>
<?= $this->partial('emails/_order', ['order' => $order]) ?>
<?= $this->partial('emails/_question', ['order' => $order, 'question' => '¿Ya lo pagaste o tenés una duda?']) ?>
