<?php
/** @var bool $isValid @var array $errors */
$field = fn (string $name, string $label, string $help = ''): string
    => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'type' => 'password', 'error' => $errors[$name] ?? '', 'help' => $help, 'attrs' => 'autocomplete="new-password" maxlength="72" required']);
?>
<?php if ($isValid): ?>
<form class="panel" method="post">
  <?= csrf_field() ?>
  <div class="brand"><?= $this->partial('partials/brand') ?></div>
  <h1>Creá una contraseña nueva</h1>
  <?= $field('new', 'Contraseña nueva', 'Al menos 10 caracteres.') ?>
  <?= $field('repeat', 'Repetila') ?>
  <button class="btn btn-primary btn-block" type="submit">Guardar e ingresar</button>
</form>
<?php else: ?>
<div class="panel">
  <h1>El enlace ya no sirve</h1>
  <p>Dura una hora y se usa una sola vez. Pedí otro y te lo mandamos.</p>
  <a class="btn btn-primary btn-block" href="<?= url('/admin/recuperar') ?>">Pedir otro enlace</a>
</div>
<?php endif ?>
