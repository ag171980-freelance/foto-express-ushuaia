<?php
/** @var array $errors */
$field = fn (string $name, string $label, string $autocomplete, string $help = ''): string
    => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'type' => 'password', 'error' => $errors[$name] ?? '', 'help' => $help, 'attrs' => "autocomplete=\"$autocomplete\" maxlength=\"72\" required"]);
?>
<h1>Cambiar contraseña</h1>
<form class="panel admin-form is-narrow" method="post" action="<?= url('/admin/clave') ?>">
  <?= csrf_field() ?>
  <?= $field('current', 'Contraseña actual', 'current-password') ?>
  <?= $field('new', 'Contraseña nueva', 'new-password', 'Al menos 10 caracteres.') ?>
  <?= $field('repeat', 'Repetila', 'new-password') ?>
  <div><button class="btn btn-primary" type="submit">Guardar</button></div>
</form>
