<?php /** @var string $label @var string $autocomplete @var string $error @var string $help */ ?>
<div class="field">
  <label for="f-password"><?= e($label) ?></label>
  <div class="pw-wrap">
    <input class="input" id="f-password" name="password" type="password" autocomplete="<?= $autocomplete ?>" maxlength="72" required<?= !empty($error) ? ' aria-invalid="true"' : '' ?>>
    <button class="icon-btn" type="button" data-pw aria-label="Mostrar contraseña"><?= icon('eye') ?></button>
  </div>
  <?php if (!empty($help)): ?><span class="field-help"><?= e($help) ?></span><?php endif ?>
  <span class="field-error"<?= !empty($error) ? '' : ' hidden' ?>><?= e($error ?? '') ?></span>
</div>
