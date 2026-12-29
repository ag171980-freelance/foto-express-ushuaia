<?php /** @var string $returnTo @var array $old @var array $errors */ ?>
<main class="auth">
  <div class="auth-main">
    <form class="auth-card" method="post" action="<?= url('/ingresar') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="volver" value="<?= e($returnTo) ?>">
      <div class="auth-head">
        <h1>Ingresá a tu cuenta</h1>
        <p class="lead">Para ver tus pedidos y comprar sin volver a cargar tus datos.</p>
      </div>
      <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo electrónico', 'type' => 'email', 'value' => $old['email'] ?? '', 'attrs' => 'autocomplete="email" required']) ?>
      <?= $this->partial('partials/password-field', ['label' => 'Contraseña', 'autocomplete' => 'current-password', 'error' => $errors['password'] ?? '']) ?>
      <div class="auth-row"><a href="<?= url('/recuperar') ?>">¿Olvidaste tu contraseña?</a></div>
      <button class="btn btn-primary btn-block" type="submit">Ingresar</button>
      <div class="divider">o</div>
      <a class="btn btn-ghost btn-block" href="<?= url($returnTo === '/datos' ? '/datos' : '/revelar') ?>">Comprar sin cuenta</a>
      <p class="auth-alt">¿Es tu primera vez? <a href="<?= url("/registro?volver=$returnTo") ?>">Creá una cuenta</a></p>
    </form>
  </div>
  <?= $this->partial('partials/auth-side', ['text' => 'Mirá en qué estado está cada pedido.']) ?>
</main>
