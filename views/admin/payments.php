<?php
/** @var array $bank @var array $errors @var bool $hasAccount @var bool $transfer @var bool $store */
$needsAccount = $transfer && !$hasAccount;
$methods = [
    ['id' => 'mercadopago', 'name' => 'Mercado Pago', 'on' => false, 'state' => 'Sin conectar', 'detail' => true, 'ready' => false],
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

<p class="admin-flash is-error" id="pay-none" role="status"<?= $transfer || $store ? ' hidden' : '' ?>>No hay ningún método activo: nadie puede terminar una compra.</p>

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
      <p class="pay-state<?= $m['id'] === 'transferencia' && $needsAccount ? ' is-danger' : '' ?>" aria-live="polite"><?= $m['state'] ?></p>
    </section>
  <?php endforeach ?>

  <div class="method-detail" id="pay-mercadopago" hidden>
    <div><div class="panel">
      <h3>Conectar con Mercado Pago</h3>
      <p>Para cobrar con tarjeta o con dinero en cuenta, primero hay que conectar la cuenta del local. Esta opción todavía no está disponible.</p>
      <button class="btn btn-primary" type="button" disabled>Conectar cuenta</button>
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
