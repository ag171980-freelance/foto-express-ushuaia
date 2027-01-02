<?php /** @var string $email @var string $error */ ?>
<form class="panel" method="post" action="<?= url('/admin/ingresar') ?>">
  <?= csrf_field() ?>
  <div class="brand"><?= $this->partial('partials/brand') ?></div>
  <h1>Panel del local</h1>
  <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo', 'type' => 'email', 'value' => $email, 'attrs' => 'autocomplete="username" required']) ?>
  <?= $this->partial('partials/field', ['name' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'error' => $error, 'attrs' => 'autocomplete="current-password" required']) ?>
  <div class="auth-row"><a href="<?= url('/admin/recuperar') ?>">¿Olvidaste tu contraseña?</a></div>
  <button class="btn btn-primary btn-block" type="submit">Ingresar</button>
</form>
