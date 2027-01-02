<?php
/** @var array $order @var array<int, array[]> $photosByItem @var string $whatsappText @var string $paidBy Quién confirmó el pago @var bool $isPaidOnline Lo confirmó Mercado Pago
 *  @var string $payStage Cómo está el pago de Mercado Pago, si falta @var string[] $reviews Pagos para revisar
 *  @var ?array $receipt Datos del pago con Mercado Pago */
use App\Services\OrderStatus;
use App\Services\PaymentMethods;
use App\Services\Permission;

$status = $order['state'];
$next = $status->next((bool) $order['is_pickup']);
$photos = array_merge(...array_values($photosByItem));
$bytes = array_sum(array_column($photos, 'size_bytes'));
$path = "/admin/pedidos/{$order['id']}";
$previous = $status->previous((bool) $order['is_pickup']);
// Un pago que confirmó Mercado Pago no se deshace: la plata entró.
$canStepBack = $previous && ($previous !== OrderStatus::AwaitingPayment || (!$isPaidOnline && admin_can(Permission::OrdersPay)));
$confirmNext = match ($next) {
    OrderStatus::InProduction => '¿Ya te pagaron ' . money((int) $order['total']) . " del pedido {$order['number']}?",
    OrderStatus::Ready => "¿El pedido {$order['number']} ya está listo para retirar?",
    OrderStatus::Shipped => "¿El pedido {$order['number']} ya salió?",
    OrderStatus::Delivered => "¿{$order['first_name']} ya " . ($order['is_pickup'] ? 'retiró' : 'recibió') . " el pedido {$order['number']}?",
    default => '',
} . ($order['email'] ? " Le avisamos a {$order['first_name']} por correo." : '');
$canPrint = $photos && admin_can(Permission::OrdersPrinted) && !in_array($status, [OrderStatus::AwaitingPayment, OrderStatus::Cancelled], true);
$phone = digits($order['phone']);
$whatsapp = whatsapp_url($whatsappText, str_starts_with($phone, '54') ? $phone : '549' . ltrim($phone, '0'));
?>
<a class="admin-back" href="<?= url('/admin') ?>"><?= icon('arrow-left') ?>Pedidos</a>
<div class="admin-head">
  <div>
    <h1>Pedido <?= e($order['number']) ?></h1>
    <p class="muted"><?= date_es($order['created_at'], true) ?></p>
  </div>
  <div class="admin-badges">
    <?php if ($order['is_urgent']): ?><span class="badge badge-ink"><?= icon('lightning') ?>Urgente, <?= e(setting('urgent_time')) ?></span><?php endif ?>
    <span class="badge oc-status <?= $status->tone() ?>"><?= icon($status->icon()) ?><?= e($status->label()) ?></span>
  </div>
</div>

<?php foreach ($reviews as $i => $review): ?>
  <div class="admin-flash is-error pay-review" role="status">
    <p><?= icon('warning-circle') ?> <?= e($review) ?></p>
    <?php if ($i === count($reviews) - 1 && admin_can(Permission::OrdersPay)): ?>
      <form method="post" action="<?= url("$path/revisado") ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Ya lo resolví</button></form>
    <?php endif ?>
  </div>
<?php endforeach ?>

<div class="admin-actions panel">
  <?php if ($payStage !== ''): ?>
    <a class="btn btn-primary" href="<?= url($path) ?>"><?= icon('arrows-clockwise') ?>Actualizar el pago</a>
    <?php if (admin_can(Permission::OrdersPay)): ?>
      <form method="post" action="<?= url("$path/avanzar") ?>" data-confirm="Los pagos con Mercado Pago se confirman solos. Seguí solo si el pedido <?= e($order['number']) ?> te lo pagaron de otra forma.">
        <?= csrf_field() ?><input type="hidden" name="from" value="<?= $status->value ?>">
        <button class="btn btn-ghost" type="submit">Me pagó de otra forma</button>
      </form>
    <?php endif ?>
  <?php elseif ($next && ($status !== OrderStatus::AwaitingPayment || admin_can(Permission::OrdersPay))): ?>
    <form method="post" action="<?= url("$path/avanzar") ?>" data-confirm="<?= e($confirmNext) ?>">
      <?= csrf_field() ?><input type="hidden" name="from" value="<?= $status->value ?>">
      <button class="btn btn-primary" type="submit"><?= icon($next->icon()) ?><?= e($next->actionLabel()) ?></button>
    </form>
  <?php endif ?>
  <a class="btn btn-ghost" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>Avisar por WhatsApp</a>
  <?php if ($status->isOpen() && admin_can(Permission::OrdersCancel)): ?>
    <form method="post" action="<?= url("$path/cancelar") ?>" data-confirm="¿Cancelar el pedido <?= e($order['number']) ?>? También se borran sus fotos.<?= $order['paid_at'] ? ' El pago no se devuelve solo: hay que devolverlo aparte.' : '' ?>">
      <?= csrf_field() ?><button class="btn btn-ghost is-danger" type="submit">Cancelar pedido</button>
    </form>
  <?php endif ?>
  <?php if ($canStepBack): ?>
    <details class="step-back">
      <summary>¿Lo marcaste por error?</summary>
      <form method="post" action="<?= url("$path/volver") ?>">
        <?= csrf_field() ?><input type="hidden" name="from" value="<?= $status->value ?>">
        <p>El pedido vuelve a <b><?= e($previous->label()) ?></b><?= $previous === OrderStatus::AwaitingPayment ? ' y deja de figurar como cobrado' : '' ?>. Queda anotado en la nota interna.</p>
        <?php if ($order['email']): ?><label class="check"><input type="checkbox" name="notify" value="1" checked>Avisarle a <?= e($order['first_name']) ?> por correo que fue un error</label><?php endif ?>
        <button class="btn btn-ghost" type="submit"><?= icon('arrow-counter-clockwise') ?>Volver al paso anterior</button>
      </form>
    </details>
  <?php endif ?>
</div>

<div class="admin-cols">
  <div>
    <section class="panel">
      <div class="panel-title">
        <h2>Productos y fotos</h2>
        <?php if ($photos): ?><a class="btn btn-dark btn-sm" data-download href="<?= url("$path/fotos") ?>"><?= icon('download-simple') ?>Descargar todas (<?= file_size($bytes) ?>)</a><?php endif ?>
      </div>
      <?php foreach ($order['items'] as $item): ?>
        <article class="admin-item">
          <div class="admin-item-head">
            <h3><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?></h3>
            <span><?= money((int) $item['total']) ?></span>
          </div>
          <?php if ($item['details']): ?><p class="muted"><?= e($item['details']) ?></p><?php endif ?>
          <?php if ($itemPhotos = $photosByItem[$item['id']] ?? []): ?>
            <ul class="admin-photos">
              <?php foreach ($itemPhotos as $photo): ?>
                <li>
                  <a data-download href="<?= url("/admin/fotos/{$photo['id']}") ?>" title="Descargar <?= e($photo['original_name']) ?>"><img src="<?= url("/foto/{$photo['token']}") ?>" alt="<?= e($photo['original_name']) ?>" loading="lazy"></a>
                  <span><?= $photo['copies'] > 0 ? plural((int) $photo['copies'], 'copia', 'copias') : 'Foto original' ?></span>
                </li>
              <?php endforeach ?>
            </ul>
          <?php endif ?>
        </article>
      <?php endforeach ?>
    </section>

    <?php if ($canPrint): ?>
      <section class="panel admin-printed">
        <h2>¿Ya imprimiste todo?</h2>
        <p>Al confirmar se borran las <?= count($photos) ?> fotos originales y se libera el espacio. <b>No se pueden recuperar</b>: revisá antes que las copias hayan salido bien.</p>
        <form method="post" action="<?= url("$path/impreso") ?>" data-confirm="Se van a borrar <?= count($photos) ?> fotos y no se pueden recuperar. ¿Ya están todas impresas?">
          <?= csrf_field() ?>
          <button class="btn btn-dark" type="submit"><?= icon('printer') ?>Ya imprimí, borrar las fotos</button>
        </form>
      </section>
    <?php elseif ($order['printed_at']): ?>
      <p class="panel muted"><?= icon('check-circle') ?> Impreso el <?= date_es($order['printed_at'], true) ?>. Las fotos ya se borraron.</p>
    <?php endif ?>
  </div>

  <aside>
    <section class="panel">
      <h2>Cliente</h2>
      <p>
        <b><?= e("{$order['first_name']} {$order['last_name']}") ?></b><br>
        DNI <?= e($order['dni']) ?><br>
        <a href="tel:<?= e($phone) ?>"><?= e($order['phone']) ?></a>
        <?php if ($order['email']): ?><br><a href="mailto:<?= e($order['email']) ?>"><?= e($order['email']) ?></a><?php endif ?>
      </p>
    </section>
    <section class="panel">
      <h2>Entrega</h2>
      <p><?= e($order['shipping_name']) ?><?php if (!$order['is_pickup']): ?><br><?= e(implode(', ', array_filter([$order['address'], $order['city'], $order['zip'], $order['province']]))) ?><?php endif ?></p>
    </section>
    <section class="panel admin-totals">
      <h2>Pago</h2>
      <p><?= e(PaymentMethods::NAMES[$order['payment_method']]) ?></p>
      <?php if ($order['paid_at']): ?>
        <p class="muted">Cobrado el <?= date_es($order['paid_at'], true) ?>.<?= $paidBy !== '' ? ' Lo confirmó ' . e($paidBy) . '.' : ($order['payment_method'] === 'mercadopago' ? ' Lo confirmó Mercado Pago.' : '') ?></p>
      <?php elseif ($payStage !== ''): ?>
        <p class="muted"><?= match ($payStage) {
            'revision' => 'Mercado Pago está revisando el pago. Se confirma solo cuando se acredita.',
            'rechazado' => 'Mercado Pago rechazó el último intento. El cliente puede probar de nuevo.',
            'sin-conexion' => 'No hay una cuenta de Mercado Pago conectada: el cliente no puede pagar por la web.',
            default => 'Todavía no pagó. Se confirma solo cuando se acredita.',
        } ?></p>
      <?php elseif ($order['payment_method'] === 'local' && $order['state']->isOpen() && admin_can(Permission::OrdersPay)): ?>
        <p class="muted">Paga en la sucursal. Confirmá el pago cuando lo cobres, así pasa a producción.</p>
      <?php endif ?>
      <?= $this->partial('partials/order-totals', ['order' => $order]) ?>
      <?php if ($receipt): ?>
        <div class="receipt" data-title="Comprobante <?= e($order['number']) ?>">
          <div class="print-only receipt-head">
            <?php if ($logo = (string) setting('logo')): ?><img src="<?= asset($logo) ?>" alt="" width="76" height="76"><?php endif ?>
            <p><b><?= e(setting('name')) ?></b><br>Pedido <?= e($order['number']) ?>, de <?= e("{$order['first_name']} {$order['last_name']}") ?><br>DNI <?= e($order['dni']) ?></p>
          </div>
          <h3>Comprobante de Mercado Pago</h3>
          <dl class="sum-list">
            <div class="sum-row"><dt>Estado</dt><dd><?= e($receipt['status']) ?></dd></div>
            <div class="sum-row"><dt>Importe</dt><dd><?= money($receipt['amount']) ?></dd></div>
            <?php if ($receipt['paid'] > $receipt['amount']): ?><div class="sum-row"><dt>Pagó con intereses</dt><dd><?= money($receipt['paid']) ?></dd></div><?php endif ?>
            <div class="sum-row"><dt>Medio</dt><dd><?= e($receipt['method']) ?></dd></div>
            <div class="sum-row"><dt>Fecha</dt><dd><?= date_es($order['paid_at'], true) ?></dd></div>
            <div class="sum-row"><dt>Operación</dt><dd><?= e($receipt['operation']) ?></dd></div>
          </dl>
          <p class="print-only">Constancia de la tienda con los datos informados por Mercado Pago. No es una factura.</p>
          <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?>Imprimir o guardar PDF</button>
        </div>
      <?php endif ?>
    </section>
    <form class="panel admin-form" method="post" action="<?= url("$path/nota") ?>">
      <?= csrf_field() ?>
      <div class="field">
        <label for="note">Nota interna</label>
        <textarea class="input" id="note" name="note" rows="3" maxlength="2000"><?= e($order['internal_note']) ?></textarea>
        <span class="field-help">El cliente no la ve.</span>
      </div>
      <div><button class="btn btn-ghost btn-sm" type="submit">Guardar nota</button></div>
    </form>
  </aside>
</div>
