<?php
/** @var ?array $customer */
$value = static fn (string $key): string => (string) ($customer[$key] ?? '');
$field = fn (string $name, string $label, string $attrs, array $extra = []): string
    => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'attrs' => $attrs, 'value' => $value($name)] + $extra);
?>
<main class="container">
  <div class="checkout-top">
    <?= $this->partial('partials/steps', ['active' => 1]) ?>
    <h1 class="h-section">Tus datos</h1>
  </div>
  <div class="co-grid">
    <form id="buyer" novalidate>
      <p class="muted login-hint">
        <?php if ($customer): ?>Ingresaste como <b><?= e($customer['first_name']) ?></b>. Revisá que los datos estén bien.
        <?php else: ?>¿Ya tenés cuenta? <a href="<?= url('/ingresar?volver=/datos') ?>">Ingresá</a> y completamos tus datos. Si no, seguí sin cuenta.<?php endif ?>
      </p>

      <section class="co-section" aria-labelledby="h-person">
        <h2 id="h-person"><?= icon('user') ?>Quién hace el pedido</h2>
        <div class="form-grid two">
          <?= $field('first_name', 'Nombre', 'autocomplete="given-name" maxlength="80" required') ?>
          <?= $field('last_name', 'Apellido', 'autocomplete="family-name" maxlength="80" required') ?>
          <?= $field('dni', 'DNI', 'inputmode="numeric" autocomplete="off" maxlength="12" required', ['help' => has_shipping() ? 'Lo pedimos para entregar o retirar el pedido.' : 'Lo pedimos para retirar el pedido.']) ?>
          <?= $field('phone', 'Teléfono', 'inputmode="tel" autocomplete="tel" maxlength="40" placeholder="2901 40-0000" required', ['type' => 'tel', 'help' => 'Te avisamos por WhatsApp cuando esté listo.']) ?>
          <?= $field('email', 'Correo electrónico', 'inputmode="email" autocomplete="email" maxlength="190" placeholder="nombre@correo.com" required', ['type' => 'email', 'span' => true, 'help' => 'Te mandamos el detalle del pedido y te avisamos cuando recibimos el pago y cuando está listo.']) ?>
        </div>
      </section>

      <section class="co-section" aria-labelledby="h-address">
        <h2 id="h-address"><i class="i-pin" aria-hidden="true"></i><span>Entrega</span></h2>
        <p class="muted" id="address-note"></p>
        <div class="form-grid two" id="address-fields" hidden>
          <?= $field('address', 'Calle y número', 'autocomplete="street-address" maxlength="190"', ['span' => true, 'help' => 'Sumá piso y departamento si tiene.']) ?>
          <?= $field('city', 'Localidad o barrio', 'autocomplete="address-level2" maxlength="120"') ?>
          <?= $field('zip', 'Código postal', 'readonly', ['help' => 'Se cambia desde el carrito, porque define el envío.']) ?>
          <?= $this->partial('partials/province-select', ['value' => $value('province')]) ?>
        </div>
      </section>

      <div class="co-actions">
        <button class="btn btn-primary btn-block" type="submit">Continuar al pago</button>
        <a class="link-btn" href="<?= url('/carrito') ?>"><?= icon('arrow-left') ?> Volver al carrito</a>
      </div>
    </form>
    <aside class="co-side"><div class="summary" id="side-summary"></div></aside>
  </div>
</main>
