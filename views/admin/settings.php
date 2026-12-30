<?php
/** @var string $groupKey @var array $group @var array $values @var array $errors */
$types = ['email' => 'email', 'url' => 'url', 'color' => 'color'];
$sections = [];
foreach ($group['fields'] as $key => $field) {
    if (!$sections || isset($group['sections'][$key])) {
        [$title, $size] = ($group['sections'][$key] ?? []) + ['', ''];
        $sections[] = ['title' => $title, 'size' => $size, 'fields' => []];
    }
    $sections[array_key_last($sections)]['fields'][$key] = $field;
}
?>
<h1><?= e($group['title']) ?></h1>
<form class="admin-form admin-sections" method="post" action="<?= url("/admin/contenido/$groupKey") ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach ($sections as $section): ?>
  <section class="panel admin-form<?= $section['size'] ? " is-{$section['size']}" : '' ?>">
  <?php if ($section['title']): ?><h2><?= e($section['title']) ?></h2><?php endif ?>
  <div class="admin-fields">
  <?php foreach ($section['fields'] as $key => $field): ?>
    <?php $value = $values[$key]; $error = $errors[$key] ?? ''; $fieldIcon = $group['icons'][$key] ?? '' ?>
    <?php if ($field['type'] === 'bool'): ?>
      <div class="field">
        <label class="check"><input type="checkbox" name="<?= $key ?>"<?= $value ? ' checked' : '' ?>><?= e($field['label']) ?></label>
        <?php if ($field['help']): ?><span class="field-help"><?= e($field['help']) ?></span><?php endif ?>
      </div>
    <?php elseif ($field['type'] === 'textarea'): ?>
      <div class="field is-wide">
        <label for="f-<?= $key ?>"><?= $fieldIcon ? icon($fieldIcon) : '' ?><?= e($field['label']) ?></label>
        <textarea class="input" id="f-<?= $key ?>" name="<?= $key ?>" rows="4"><?= e($value) ?></textarea>
        <?php if ($field['help']): ?><span class="field-help"><?= e($field['help']) ?></span><?php endif ?>
      </div>
    <?php elseif ($field['type'] === 'image'): ?>
      <div class="field is-image">
        <label for="f-<?= $key ?>"><?= $fieldIcon ? icon($fieldIcon) : '' ?><?= e($field['label']) ?></label>
        <?php if ($value): ?>
          <div class="admin-image"><img src="<?= asset((string) $value) ?>" alt=""><label class="check"><input type="checkbox" name="remove_<?= $key ?>">Quitar</label></div>
        <?php endif ?>
        <input class="input" id="f-<?= $key ?>" type="file" name="<?= $key ?>" accept="image/jpeg,image/png,image/webp">
        <?php if ($field['help']): ?><span class="field-help"><?= e($field['help']) ?></span><?php endif ?>
        <?php if ($error): ?><span class="field-error"><?= e($error) ?></span><?php endif ?>
      </div>
    <?php else: ?>
      <?= $this->partial('partials/field', [
          'name' => $key, 'icon' => $fieldIcon, 'label' => $field['label'], 'help' => $field['help'], 'error' => $error,
          'type' => $types[$field['type']] ?? 'text', 'value' => $value === -1 ? '' : $value,
          'attrs' => $field['type'] === 'number' ? 'inputmode="numeric"' : '',
      ]) ?>
    <?php endif ?>
  <?php endforeach ?>
  </div>
  </section>
  <?php endforeach ?>
  <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar cambios</button></div>
</form>
