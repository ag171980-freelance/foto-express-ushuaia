<?php
/** @var string $list @var array $definition @var array $row @var array $errors @var string $listPath */
use App\Services\ContentTokens;

// Los campos cortos van en fila; los textos largos y las casillas, abajo a todo el ancho.
$types = array_column($definition['fields'], 'type');
$short = count(array_diff($types, ['textarea', 'bool']));
$layout = in_array('textarea', $types, true) ? 'is-text' : ($short % 3 ? '' : 'is-three');
$checks = array_filter($definition['fields'], static fn ($field) => $field['type'] === 'bool');
?>
<a class="admin-back" href="<?= url($listPath) ?>"><?= icon('arrow-left') ?><?= e($definition['title']) ?></a>
<h1><?= $row['id'] ? 'Editar' : e($definition['new']) ?></h1>
<form class="panel admin-form" method="post" action="<?= url("/admin/lista/$list/{$row['id']}") ?>">
  <?= csrf_field() ?>
  <div class="admin-fields <?= $layout ?>">
  <?php foreach (array_diff_key($definition['fields'], $checks) as $key => $field): ?>
    <?php $value = $row[$key]; $error = $errors[$key] ?? '' ?>
    <?php if ($field['type'] === 'textarea'): ?>
      <div class="field is-wide">
        <label for="f-<?= $key ?>"><?= e($field['label']) ?></label>
        <textarea class="input" id="f-<?= $key ?>" name="<?= $key ?>" rows="5"><?= e($value) ?></textarea>
        <?php if (!empty($field['tokens'])): ?><span class="field-help">Estos datos se completan solos: <?= e(implode(', ', ContentTokens::AVAILABLE)) ?>.</span><?php endif ?>
        <?php if ($error): ?><span class="field-error"><?= e($error) ?></span><?php endif ?>
      </div>
    <?php elseif ($field['type'] === 'select'): ?>
      <div class="field">
        <label for="f-<?= $key ?>"><?= e($field['label']) ?></label>
        <select class="select" id="f-<?= $key ?>" name="<?= $key ?>"><?php foreach ($field['options'] as $id => $label): ?><option value="<?= $id ?>"<?= $id === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select>
      </div>
    <?php else: ?>
      <?= $this->partial('partials/field', [
          'name' => $key, 'label' => $field['label'], 'help' => $field['help'] ?? '', 'error' => $error,
          'type' => $field['type'] === 'date' ? 'date' : 'text', 'value' => $value === -1 ? '' : $value,
          'attrs' => in_array($field['type'], ['number', 'percent', 'zip'], true) ? 'inputmode="numeric"' : '',
      ]) ?>
    <?php endif ?>
  <?php endforeach ?>
  </div>
  <?php if ($checks): ?>
    <div class="admin-checks">
      <?php foreach ($checks as $key => $field): ?><label class="check"><input type="checkbox" name="<?= $key ?>"<?= $row[$key] ? ' checked' : '' ?>><?= e($field['label']) ?></label><?php endforeach ?>
    </div>
  <?php endif ?>
  <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar</button></div>
</form>
<?php if ($row['id']): ?>
  <form class="admin-delete" method="post" action="<?= url("/admin/lista/$list/{$row['id']}/borrar") ?>" data-confirm="¿Borrarlo? No se puede deshacer.">
    <?= csrf_field() ?><button class="link-btn is-danger" type="submit">Borrar</button>
  </form>
<?php endif ?>
