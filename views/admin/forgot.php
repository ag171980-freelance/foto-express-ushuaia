<?php /** @var string $email @var string $error */ ?>
<form class="panel" method="post" action="<?= url('/admin/recuperar') ?>">
  <?= csrf_field() ?>
  <a class="auth-back" href="<?= url('/admin/ingresar') ?>"><?= icon('arrow-left') ?>Volver a ingresar</a>
  <h1>Recuperá tu contraseña</h1>
  <p>Escribí el correo con el que entrás al panel y te mandamos un enlace para crear una nueva.</p>
  <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo', 'type' => 'email', 'value' => $email, 'error' => $error, 'attrs' => 'autocomplete="username" required']) ?>
  <button class="btn btn-primary btn-block" type="submit">Mandarme el enlace</button>
</form>
