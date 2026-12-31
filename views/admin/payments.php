<?php
/** @var array $bank @var array $errors @var bool $hasAccount @var bool $transfer @var bool $store
 *  @var array $mercadoPago account, isConnected, isOn, canConnect, isOwner (superadmin) e isTest */
$account = $mercadoPago['account'];
$mustReconnect = $account && $account['needs_reconnect'];
$mpState = match (true) {
    !$account => 'Sin conectar',
    $mustReconnect => 'Hay que conectar la cuenta de nuevo',
    $mercadoPago['isOn'] => $mercadoPago['isTest'] ? 'Activo, en modo de prueba' : 'Activo',
    default => 'Desactivado',
};
$needsAccount = $transfer && !$hasAccount;
$methods = [
    ['id' => 'mercadopago', 'name' => 'Mercado Pago', 'on' => $mercadoPago['isOn'], 'state' => $mpState, 'detail' => true, 'ready' => $mercadoPago['isConnected']],
    ['id' => 'transferencia', 'name' => 'Transferencia', 'on' => $transfer, 'state' => $needsAccount ? 'Faltan los datos de la cuenta' : ($transfer ? 'Activo' : 'Desactivado'), 'detail' => true, 'ready' => true],
    ['id' => 'local', 'name' => 'Pago en sucursal', 'on' => $store, 'state' => $store ? 'Activo, en efectivo o con tarjeta' : 'Desactivado', 'detail' => false, 'ready' => true],
];
$icons = [
    'mercadopago' => '<img src="' . asset('assets/icons/mp.svg') . '" alt="" width="34" height="32">',
    'transferencia' => icon('bank'),
    'local' => icon('storefront'),
];
$open = $errors ? 'transferencia' : '';
?>
<div class="admin-head">
  <div><h1>Métodos de pago</h1><p class="muted">Lo que actives aparece como opción al confirmar la compra.</p></div>
</div>

<p class="admin-flash is-error" id="pay-none" role="status"<?= $transfer || $store || $mercadoPago['isOn'] ? ' hidden' : '' ?>>No hay ningún método activo: nadie puede terminar una compra.</p>

<div class="pay-methods">
  <?php foreach ($methods as $m): ?>
    <section class="method-card" data-method="<?= $m['id'] ?>" aria-label="<?= $m['name'] ?>">
      <span class="pay-logo"><?= $icons[$m['id']] ?></span>
      <form class="pay-switch" method="post" action="<?= url("/admin/pagos/{$m['id']}/activo") ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="activo" value="<?= $m['on'] ? '0' : '1' ?>">
        <button class="switch" type="submit" role="switch" aria-checked="<?= $m['on'] ? 'true' : 'false' ?>" aria-label="Aceptar <?= $m['name'] ?>"<?= $m['ready'] ? '' : ' disabled title="Primero hay que conectar la cuenta"' ?>></button>
      </form>
      <?php if ($m['detail']): ?>
        <h2><button class="pay-open" type="button" aria-expanded="<?= $open === $m['id'] ? 'true' : 'false' ?>" aria-controls="pay-<?= $m['id'] ?>"><?= $m['name'] ?><?= icon('caret-down') ?></button></h2>
      <?php else: ?>
        <h2><?= $m['name'] ?></h2>
      <?php endif ?>
      <p class="pay-state<?= ($m['id'] === 'transferencia' && $needsAccount) || ($m['id'] === 'mercadopago' && $mustReconnect) ? ' is-danger' : '' ?>" aria-live="polite"><?= $m['state'] ?></p>
    </section>
  <?php endforeach ?>

  <div class="method-detail" id="pay-mercadopago" hidden>
    <div><div class="panel">
      <?php if ($account): ?>
        <h3>Cuenta conectada</h3>
        <p><b><?= e($account['name']) ?></b>, desde el <?= date_es($account['connected_at']) ?>. Los pagos entran directo a esta cuenta y los pedidos se marcan como pagos solos.</p>
        <?php if ($mustReconnect): ?><p class="pay-state is-danger">El permiso vence el <?= date_es($account['expires_at']) ?> y no se pudo renovar. Conectá la cuenta de nuevo para seguir cobrando.</p><?php endif ?>
      <?php else: ?>
        <h3>Conectar con Mercado Pago</h3>
        <p>Para cobrar con tarjeta o con dinero en cuenta, primero hay que conectar la cuenta del local. Vas a ingresar en la página de Mercado Pago y dar el permiso ahí: esta web no ve tu contraseña.<?= $mercadoPago['canConnect'] ? '' : ' Esta opción todavía no está disponible.' ?></p>
      <?php endif ?>
      <?php if ($mercadoPago['isTest'] && $mercadoPago['canConnect']): ?><p class="muted">Está en modo de prueba: no se cobra de verdad.</p><?php endif ?>
      <?php if (!$mercadoPago['isOwner']): ?>
        <p class="muted">Solo el dueño puede conectar o desconectar la cuenta.</p>
      <?php else: ?>
        <div class="pay-connect">
          <?php if (!$account || $mustReconnect): ?>
            <?php if ($mercadoPago['canConnect']): ?>
              <a class="btn btn-primary" data-external href="<?= url('/admin/mercadopago/conectar') ?>">Conectar cuenta</a>
            <?php else: ?>
              <button class="btn btn-primary" type="button" disabled>Conectar cuenta</button>
            <?php endif ?>
          <?php endif ?>
          <?php if ($account): ?>
            <form method="post" action="<?= url('/admin/mercadopago/desconectar') ?>" data-confirm="¿Desconectar la cuenta? La web deja de ofrecer Mercado Pago y los pagos sin terminar se anulan.">
              <?= csrf_field() ?><button class="btn btn-ghost is-danger" type="submit">Desconectar</button>
            </form>
          <?php endif ?>
        </div>
      <?php endif ?>
    </div></div>
  </div>

  <div class="method-detail<?= $open === 'transferencia' ? ' is-open' : '' ?>" id="pay-transferencia"<?= $open === 'transferencia' ? '' : ' hidden' ?>>
    <div><form class="panel admin-form" method="post" action="<?= url('/admin/pagos/transferencia') ?>">
      <?= csrf_field() ?>
      <div><h3>Datos de la cuenta</h3><p class="muted">El cliente los ve al confirmar un pedido por transferencia.</p></div>
      <div class="admin-fields is-four">
        <?= $this->partial('partials/field', ['name' => 'bank_alias', 'label' => 'Alias', 'value' => $bank['bank_alias'], 'error' => $errors['bank_alias'] ?? '', 'attrs' => 'autocomplete="off" autocapitalize="off" spellcheck="false"']) ?>
        <?= $this->partial('partials/field', ['name' => 'bank_cbu', 'label' => 'CBU o CVU', 'value' => $bank['bank_cbu'], 'error' => $errors['bank_cbu'] ?? '', 'attrs' => 'inputmode="numeric" autocomplete="off"']) ?>
        <?= $this->partial('partials/field', ['name' => 'bank_name', 'label' => 'Banco', 'value' => $bank['bank_name']]) ?>
        <?= $this->partial('partials/field', ['name' => 'bank_holder', 'label' => 'Titular', 'value' => $bank['bank_holder']]) ?>
      </div>
      <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar datos</button></div>
    </form></div>
  </div>
</div>
