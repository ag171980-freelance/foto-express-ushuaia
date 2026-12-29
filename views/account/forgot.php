<?php /** @var array $old @var array $errors */ ?>
<main class="auth">
  <div class="auth-main">
    <form class="auth-card" method="post" action="<?= url('/recuperar') ?>">
      <?= csrf_field() ?>
      <a class="auth-back" href="<?= url('/ingresar') ?>"><?= icon('arrow-left') ?>Volver a ingresar</a>
      <div class="auth-head">
        <h1>Recuperá tu contraseña</h1>
        <p class="lead">Escribí el correo de tu cuenta y te mandamos un enlace para crear una nueva.</p>
      </div>
      <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo electrónico', 'type' => 'email', 'value' => $old['email'] ?? '', 'error' => $errors['email'] ?? '', 'attrs' => 'autocomplete="email" required']) ?>
      <button class="btn btn-primary btn-block" type="submit">Mandarme el enlace</button>
    </form>
  </div>
  <?= $this->partial('partials/auth-side', ['text' => 'Mirá en qué estado está cada pedido.']) ?>
</main>
