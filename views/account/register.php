<?php
/** @var string $returnTo @var array $old @var array $errors */
$field = fn (string $name, string $label, string $attrs, array $extra = []): string
    => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'attrs' => $attrs, 'value' => $old[$name] ?? '', 'error' => $errors[$name] ?? ''] + $extra);
?>
<main class="auth">
  <div class="auth-main">
    <form class="auth-card" method="post" action="<?= url('/registro') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="volver" value="<?= e($returnTo) ?>">
      <div class="auth-head">
        <h1>Creá tu cuenta</h1>
        <p class="lead">Guardamos tus datos para que el próximo pedido sea más rápido.</p>
      </div>
      <div class="form-grid two">
        <?= $field('first_name', 'Nombre', 'autocomplete="given-name" maxlength="80" required') ?>
        <?= $field('last_name', 'Apellido', 'autocomplete="family-name" maxlength="80" required') ?>
      </div>
      <?= $field('email', 'Correo electrónico', 'autocomplete="email" maxlength="190" required', ['type' => 'email']) ?>
      <?= $field('phone', 'Teléfono', 'autocomplete="tel" maxlength="40" required', ['type' => 'tel', 'help' => 'Te avisamos por WhatsApp cuando tu pedido esté listo.']) ?>
      <?= $this->partial('partials/password-field', ['label' => 'Contraseña', 'autocomplete' => 'new-password', 'error' => $errors['password'] ?? '', 'help' => 'Al menos 8 caracteres.']) ?>
      <label class="check"><input type="checkbox" name="wants_promos"<?= !empty($old['wants_promos']) ? ' checked' : '' ?>>Quiero recibir descuentos y promociones por correo</label>
      <button class="btn btn-primary btn-block" type="submit">Crear cuenta</button>
      <p class="auth-alt">¿Ya tenés cuenta? <a href="<?= url("/ingresar?volver=$returnTo") ?>">Ingresá</a></p>
    </form>
  </div>
  <?= $this->partial('partials/auth-side', ['text' => 'Tus datos quedan guardados y el próximo pedido lleva menos pasos.']) ?>
</main>
