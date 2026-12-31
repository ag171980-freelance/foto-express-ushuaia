<?php
/** @var array $order @var array<int, array[]> $photosByItem @var string $whatsappText @var string $paidBy Quién confirmó el pago */
use App\Services\OrderStatus;
use App\Services\PaymentMethods;
use App\Services\Permission;

$status = $order['state'];
$next = $status->next((bool) $order['is_pickup']);
$photos = array_merge(...array_values($photosByItem));
$bytes = array_sum(array_column($photos, 'size_bytes'));
$path = "/admin/pedidos/{$order['id']}";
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

<div class="admin-actions panel">
  <?php if ($next && ($status !== OrderStatus::AwaitingPayment || admin_can(Permission::OrdersPay))): ?>
    <form method="post" action="<?= url("$path/avanzar") ?>">
      <?= csrf_field() ?><input type="hidden" name="from" value="<?= $status->value ?>">
      <button class="btn btn-primary" type="submit"><?= icon($next->icon()) ?><?= e($next->actionLabel()) ?></button>
    </form>
  <?php endif ?>
  <a class="btn btn-ghost" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>Avisar por WhatsApp</a>
  <?php if ($status->isOpen() && admin_can(Permission::OrdersCancel)): ?>
    <form method="post" action="<?= url("$path/cancelar") ?>" data-confirm="¿Cancelar el pedido <?= e($order['number']) ?>? También se borran sus fotos.">
      <?= csrf_field() ?><button class="btn btn-ghost is-danger" type="submit">Cancelar pedido</button>
    </form>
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
        <p class="muted">Cobrado el <?= date_es($order['paid_at'], true) ?>.<?= $paidBy !== '' ? ' Lo confirmó ' . e($paidBy) . '.' : '' ?></p>
      <?php elseif ($order['payment_method'] === 'local' && $order['state']->isOpen() && admin_can(Permission::OrdersPay)): ?>
        <p class="muted">Paga en la sucursal. Confirmá el pago cuando lo cobres, así pasa a producción.</p>
      <?php endif ?>
      <?= $this->partial('partials/order-totals', ['order' => $order]) ?>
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
