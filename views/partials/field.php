<?php
/** Campo de formulario con su error.
 *  @var string $name @var string $label
 *  Opcionales: value, error, type, help, icon, optional, span, attrs (HTML ya armado). */
$type ??= 'text';
$error ??= '';
$id = "f-$name";
?>
<div class="field<?= !empty($span) ? ' span-2' : '' ?>">
  <label for="<?= $id ?>"><?= !empty($icon) ? icon($icon) : '' ?><?= e($label) ?><?= !empty($optional) ? ' <span class="opt">(opcional)</span>' : '' ?></label>
  <input class="input" id="<?= $id ?>" name="<?= e($name) ?>" type="<?= $type ?>" value="<?= e($value ?? '') ?>" <?= $attrs ?? '' ?><?= $error ? ' aria-invalid="true"' : '' ?>>
  <?php if (!empty($help)): ?><span class="field-help"><?= e($help) ?></span><?php endif ?>
  <span class="field-error"<?= $error ? '' : ' hidden' ?>><?= e($error) ?></span>
</div>
