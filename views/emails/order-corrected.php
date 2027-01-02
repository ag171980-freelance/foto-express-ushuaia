<?php
/** El local marcó un paso por error y lo volvió atrás. @var array $order Con el estado corregido. @var string $message */
use App\Services\OrderStatus;
?>
<?= $this->partial('emails/_steps', ['order' => $order]) ?>
<?= $this->partial('emails/_title', [
    'icon' => $order['state'] === OrderStatus::AwaitingPayment ? 'hourglass-medium' : $order['state']->icon(),
    'title' => 'Nos equivocamos con el aviso anterior',
    'lead' => $message,
]) ?>
<p style="margin:0 0 6px;text-align:center">Pedido <b><?= e($order['number']) ?></b></p>
<?= $this->partial('emails/_button', ['href' => absolute_url("/pedido/{$order['token']}"), 'label' => 'Ver mi pedido']) ?>
<?= $this->partial('emails/_question', ['order' => $order, 'question' => '¿Tenés una duda?']) ?>
