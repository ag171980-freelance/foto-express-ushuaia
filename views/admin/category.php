<?php /** @var array $category @var array $errors */ ?>
<a class="admin-back" href="<?= url('/admin/categorias') ?>"><?= icon('arrow-left') ?>Categorías</a>
<h1><?= $category['id'] ? 'Editar categoría' : 'Nueva categoría' ?></h1>
<form class="panel admin-form" method="post" action="<?= url("/admin/categorias/{$category['id']}") ?>">
  <?= csrf_field() ?>
  <div class="admin-fields is-three">
  <?= $this->partial('partials/field', ['name' => 'name', 'label' => 'Nombre', 'value' => $category['name'], 'error' => $errors['name'] ?? '', 'attrs' => 'maxlength="80" required']) ?>
  <?= $this->partial('partials/field', ['name' => 'intro', 'label' => 'Descripción', 'optional' => true, 'value' => $category['intro'], 'error' => $errors['intro'] ?? '', 'attrs' => 'maxlength="255"', 'help' => 'Se ve debajo del título, en la página de la categoría.']) ?>
  <?= $this->partial('partials/field', ['name' => 'position', 'label' => 'Orden', 'value' => $category['position'] === -1 ? '' : $category['position'], 'error' => $errors['position'] ?? '', 'attrs' => 'inputmode="numeric" required', 'help' => 'Los números más bajos van primero.']) ?>
  </div>
  <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar</button></div>
</form>
<?php if ($category['id'] && !$category['total_count']): ?>
  <form class="admin-delete" method="post" action="<?= url("/admin/categorias/{$category['id']}/borrar") ?>" data-confirm="¿Borrar esta categoría? No se puede deshacer.">
    <?= csrf_field() ?><button class="link-btn is-danger" type="submit">Borrar categoría</button>
  </form>
<?php elseif ($category['id']): ?>
  <p class="muted">Para borrarla, primero mové o borrá sus productos (<?= (int) $category['total_count'] ?>).</p>
<?php endif ?>
