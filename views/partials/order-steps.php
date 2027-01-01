<?php
/** @var array $order */
use App\Services\OrderSteps;
use App\Services\OrderStatus;

$steps = OrderSteps::for($order);
if (!$steps) {
    return;
}
// Entregado es el último paso: ya pasó, y también es donde está.
$here = $order['state'] === OrderStatus::Delivered ? count($steps) - 1 : array_search(OrderSteps::CURRENT, array_column($steps, 'phase'), true);
?>
<ol class="track" aria-label="Estado del pedido">
  <?php foreach ($steps as $i => $step): ?>
    <li class="<?= ['is-todo', 'is-current', 'is-done'][$step['phase']] ?>"<?= $i ? ' style="--i: ' . ($i - 1) . '"' : '' ?><?= $i === $here ? ' aria-current="step"' : '' ?>>
      <span class="track-dot"><?= icon($step['icon']) ?></span><span class="track-label"><?= $step['label'] ?></span>
    </li>
  <?php endforeach ?>
</ol>
