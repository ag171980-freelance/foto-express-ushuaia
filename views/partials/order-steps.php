<?php
/** Recorrido del pedido: lo que ya pasó, dónde está y lo que falta. @var array $order */
use App\Services\OrderStatus;

$handover = $order['is_pickup'] ? OrderStatus::Ready : OrderStatus::Shipped;
$path = [OrderStatus::AwaitingPayment, OrderStatus::InProduction, $handover, OrderStatus::Delivered];
$current = array_search($order['state'], $path, true);
if ($current === false) {
    return;   // cancelado: no hay próximos pasos
}
$isFinished = $order['state'] === OrderStatus::Delivered;
// [falta, ahora, ya pasó]
$labels = [
    ['Pago', 'Esperando el pago', 'Pagado'],
    ['Impresión', 'En impresión', 'Impreso'],
    $order['is_pickup'] ? ['Listo para retirar', 'Listo para retirar', 'Listo'] : ['En camino', 'En camino', 'Enviado'],
    ['Entregado', 'Entregado', 'Entregado'],
];
?>
<ol class="track" aria-label="Estado del pedido">
  <li class="is-done"><span class="track-dot"><?= icon('check') ?></span><span class="track-label">Recibido</span></li>
  <?php foreach ($path as $i => $step): ?>
    <?php $phase = $i < $current || $isFinished ? 2 : ($i === $current ? 1 : 0) ?>
    <li class="<?= ['is-todo', 'is-current', 'is-done'][$phase] ?>" style="--i: <?= $i ?>"<?= $i === $current ? ' aria-current="step"' : '' ?>>
      <span class="track-dot"><?= icon($phase === 2 ? 'check' : $step->icon()) ?></span><span class="track-label"><?= $labels[$i][$phase] ?></span>
    </li>
  <?php endforeach ?>
</ol>
