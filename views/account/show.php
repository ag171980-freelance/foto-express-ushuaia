<?php
/** @var array $customer @var array $orders @var array $errors */
use App\Services\OrderStatus;

$field = fn (string $name, string $label, string $attrs, array $extra = []): string
    => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'attrs' => $attrs, 'value' => $customer[$name], 'error' => $errors[$name] ?? ''] + $extra);
?>
<main class="container account">
  <div class="acc-head">
    <span class="auth-icon auth-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($customer['first_name'], 0, 1))) ?></span>
    <div>
      <h1 class="h-section">Hola, <?= e($customer['first_name']) ?></h1>
      <p class="muted"><?= e($customer['email']) ?></p>
    </div>
    <form class="acc-out" method="post" action="<?= url('/salir') ?>"><?= csrf_field() ?><button class="link-btn" type="submit"><?= icon('sign-out') ?>Cerrar sesión</button></form>
  </div>

  <div class="co-grid acc-grid">
    <section class="co-section" id="pedidos" aria-labelledby="h-orders">
      <h2 id="h-orders"><?= icon('package') ?>Mis pedidos</h2>
      <?php foreach ($orders as $order): ?>
        <?php $status = $order['state'] ?>
        <article class="order-card">
          <div class="oc-head">
            <div>
              <h3>Pedido <?= e($order['number']) ?></h3>
              <p class="muted"><?= date_es($order['created_at']) ?></p>
            </div>
            <span class="badge oc-status <?= $status->tone() ?>"><?= icon($status->icon()) ?><?= e($status->label()) ?></span>
          </div>
          <p class="oc-note"><?= e($order['message']) ?></p>
          <details class="oc-detail">
            <summary>Ver detalle<?= icon('caret-down') ?></summary>
            <div class="oc-body">
              <?= $this->partial('partials/order-totals', ['order' => $order, 'showTotal' => false]) ?>
              <?php if ($status === OrderStatus::AwaitingPayment && $order['payment_method'] === 'transferencia'): ?><?= $this->partial('partials/bank-details', ['order' => $order]) ?><?php endif ?>
            </div>
          </details>
          <div class="oc-foot">
            <span class="oc-total"><small>Total</small><b><?= money((int) $order['total']) ?></b></span>
            <a class="btn btn-ghost btn-sm" href="<?= url("/pedido/{$order['token']}") ?>">Ver el pedido</a>
          </div>
        </article>
      <?php endforeach ?>
      <?php if (!$orders): ?>
        <div class="empty">
          <div class="print"><?= icon('image') ?></div>
          <h2>Todavía no hiciste pedidos</h2>
          <p>Los que hagas con tu cuenta van a aparecer acá, con su estado.</p>
          <a class="btn btn-primary" href="<?= url('/revelar') ?>">Subir fotos</a>
        </div>
      <?php endif ?>
    </section>

    <aside class="co-side" id="datos" aria-labelledby="h-data">
      <form class="summary" method="post" action="<?= url('/cuenta') ?>">
        <?= csrf_field() ?>
        <h2 id="h-data">Mis datos</h2>
        <p class="field-help">Los usamos para completar el pedido cuando comprás.</p>
        <div class="form-grid two">
          <?= $field('first_name', 'Nombre', 'autocomplete="given-name" maxlength="80" required') ?>
          <?= $field('last_name', 'Apellido', 'autocomplete="family-name" maxlength="80" required') ?>
          <?= $field('phone', 'Teléfono', 'autocomplete="tel" maxlength="40" required', ['type' => 'tel']) ?>
          <?= $field('dni', 'DNI', 'inputmode="numeric" maxlength="12"') ?>
          <?= $field('address', 'Dirección', 'autocomplete="street-address" maxlength="190"', ['span' => true]) ?>
          <?= $field('city', 'Localidad', 'autocomplete="address-level2" maxlength="120"') ?>
          <?= $field('zip', 'Código postal', 'autocomplete="postal-code" inputmode="numeric" maxlength="4"') ?>
          <?= $this->partial('partials/province-select', ['value' => $customer['province']]) ?>
        </div>
        <label class="check"><input type="checkbox" name="wants_promos"<?= $customer['wants_promos'] ? ' checked' : '' ?>>Quiero recibir promociones por correo</label>
        <button class="btn btn-primary" type="submit">Guardar cambios</button>
      </form>
    </aside>
  </div>
</main>
