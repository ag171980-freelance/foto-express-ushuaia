<?php
/** @var array $account @var array $errors @var App\Services\Permission[] $granted */
use App\Services\Permission;

$password = $this->partial('partials/field', [
    'name' => 'password', 'label' => $account['id'] ? 'Contraseña nueva' : 'Contraseña', 'error' => $errors['password'] ?? '',
    'help' => 'Al menos 10 caracteres. Se ve mientras la escribís para que puedas pasársela; después la puede cambiar.',
    'attrs' => 'autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="72" required',
]);
$check = static fn (Permission $p): string => '<label class="check"><input type="checkbox" name="permissions[]" value="' . $p->value . '"'
    . (in_array($p, $granted, true) ? ' checked' : '') . (in_array($p, Permission::DEFAULTS, true) ? ' data-default' : '') . '><span>' . e($p->label())
    . ($p->help() !== '' ? '<small>' . e($p->help()) . '</small>' : '') . '</span></label>';
?>
<a class="admin-back" href="<?= url('/admin/cuentas') ?>"><?= icon('arrow-left') ?>Cuentas</a>
<h1><?= $account['id'] ? 'Editar cuenta' : 'Nueva cuenta' ?></h1>
<form class="panel admin-form" method="post" action="<?= url("/admin/cuentas/{$account['id']}") ?>">
  <?= csrf_field() ?>
  <div class="admin-fields is-three">
    <?= $this->partial('partials/field', ['name' => 'name', 'label' => 'Nombre', 'value' => $account['name'], 'error' => $errors['name'] ?? '', 'attrs' => 'autocomplete="off" maxlength="80" required']) ?>
    <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo', 'type' => 'email', 'value' => $account['email'], 'error' => $errors['email'] ?? '', 'attrs' => 'autocomplete="off" maxlength="190" required', 'help' => 'Con este correo ingresa al panel y recupera la contraseña: tiene que ser real.']) ?>
    <?= $account['id'] ? '' : $password ?>
  </div>
  <fieldset class="perms">
    <legend>A qué le das acceso</legend>
    <p class="muted">Vienen marcados los accesos habituales de un admin. <button class="link-btn" type="button" id="perms-default">Volver a los habituales</button></p>
    <?php if (isset($errors['permissions'])): ?><span class="field-error"><?= e($errors['permissions']) ?></span><?php endif ?>
    <div class="perms-grid">
      <?php foreach (Permission::cases() as $section): ?>
        <?php if ($section->parent() !== null) { continue; } ?>
        <?php $children = array_filter(Permission::cases(), static fn ($p) => $p->parent() === $section) ?>
        <div class="perms-group">
          <?= $check($section) ?>
          <?php if ($children): ?><div class="perms-more"><?= implode('', array_map($check, $children)) ?></div><?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
  </fieldset>
  <div class="admin-save"><button class="btn btn-primary" type="submit"><?= $account['id'] ? 'Guardar' : 'Crear cuenta' ?></button></div>
</form>
<?php if ($account['id']): ?>
  <form class="panel admin-form" method="post" action="<?= url("/admin/cuentas/{$account['id']}/clave") ?>">
    <?= csrf_field() ?>
    <h2>Darle una contraseña nueva</h2>
    <div class="admin-fields is-three"><?= $password ?></div>
    <div><button class="btn btn-ghost" type="submit">Cambiar contraseña</button></div>
  </form>
<?php endif ?>
