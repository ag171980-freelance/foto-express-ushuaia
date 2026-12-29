<?php
/** @var array $order @var bool $isNew @var ?array $customer */
use App\Services\OrderStatus;

$status = $order['state'];
$isTransfer = $order['payment_method'] === 'transferencia' && $status === OrderStatus::AwaitingPayment;
$address = app(App\Services\Settings::class)->fullAddress();
$hours = lc_first((string) setting('hours'));
$ready = $order['is_urgent'] ? (string) setting('urgent_time') : ($order['ready_hours'] ? "{$order['ready_hours']} hs" : '');
$whatsapp = whatsapp_url("Hola, les mando el comprobante del pedido {$order['number']}");
$isActive = in_array($status, [OrderStatus::AwaitingPayment, OrderStatus::InProduction], true);
?>
<main class="container">
  <div class="done-wrap">
    <div class="done-box">
      <span class="done-icon"><?= icon($isNew ? 'check' : $status->icon()) ?></span>
      <div class="done-title">
        <h1><?= $isNew ? 'Recibimos tu pedido. ¡Gracias, ' . e($order['first_name']) . '!' : 'Pedido ' . e($order['number']) ?></h1>
        <p class="order-no">Pedido <b><?= e($order['number']) ?></b> · <?= money((int) $order['total']) ?></p>
        <?php if (!$isNew): ?><p><span class="badge oc-status <?= $status->tone() ?>"><?= icon($status->icon()) ?><?= e($status->label()) ?></span></p><?php endif ?>
      </div>

      <?php if ($isTransfer): ?>
        <div class="done-step">
          <h2>Para terminar, transferí <?= money((int) $order['total']) ?></h2>
          <?= $this->partial('partials/bank-details', ['order' => $order]) ?>
          <?php if ($whatsapp): ?><a class="btn btn-wa" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>Mandar el comprobante por WhatsApp</a><?php endif ?>
          <p class="field-help">Empezamos a revelar cuando se acredita la transferencia.</p>
        </div>
      <?php endif ?>

      <?php if ($isActive): ?>
      <ul class="next-steps">
        <?php if ($order['payment_method'] === 'efectivo'): ?><li><?= icon('money') ?><span>Pagás <b><?= money((int) $order['total']) ?></b> en efectivo cuando retirás.</span></li><?php endif ?>
        <?php if ($order['is_pickup']): ?>
          <li><?= icon('storefront') ?><span>Lo retirás en <b><?= e($address) ?></b>, <?= e($hours) ?><?= $ready ? '. Va a estar listo en ' . e($ready) : '' ?>. Para retirar, mostrá tu DNI y el número de pedido.</span></li>
        <?php else: ?>
          <li><?= icon('truck') ?><span>Lo enviamos a <b><?= e("{$order['address']}, {$order['city']}") ?></b><?= $ready ? '. Está listo para salir en ' . e($ready) : '' ?>.</span></li>
        <?php endif ?>
        <li><i class="i-wa" aria-hidden="true"></i><span>Te avisamos al <?= e($order['phone']) ?> cuando esté listo<?= $order['email'] ? ' y te mandamos el detalle a ' . e($order['email']) : '. Guardá esta página para seguir tu pedido' ?>.</span></li>
      </ul>
      <?php elseif ($status === OrderStatus::Ready): ?>
        <p>Retiralo en <b><?= e($address) ?></b>, <?= e($hours) ?>. Traé tu DNI y el número de pedido.</p>
      <?php endif ?>

      <details class="oc-detail done-detail"<?= $isNew ? '' : ' open' ?>>
        <summary>Ver el detalle del pedido<?= icon('caret-down') ?></summary>
        <div class="oc-body"><?= $this->partial('partials/order-totals', ['order' => $order]) ?></div>
      </details>

      <div class="done-actions">
        <?php if ($customer): ?><a class="btn btn-primary" href="<?= url('/cuenta#pedidos') ?>">Ver mis pedidos</a><?php endif ?>
        <a class="btn <?= $customer ? 'btn-ghost' : 'btn-primary' ?>" href="<?= url('/') ?>">Volver al inicio</a>
      </div>
      <?php if (whatsapp_url()): ?><p class="field-help">¿Algo no está bien? <a href="<?= e(whatsapp_url("Hola, tengo una consulta por el pedido {$order['number']}")) ?>" target="_blank" rel="noopener">Escribinos por WhatsApp</a> con el número de pedido.</p><?php endif ?>
    </div>
  </div>
</main>
