<?php /** @var string $href @var string $label @var ?string $color Fondo. Vacío, tinta. */ ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:12px"><tr><td align="center" bgcolor="<?= $color ?? '#19171c' ?>" style="border-radius:10px;background:<?= $color ?? '#19171c' ?>">
  <a href="<?= e($href) ?>" style="display:block;padding:14px 20px;color:#ffffff;font-weight:bold;text-decoration:none"><?= e($label) ?></a>
</td></tr></table>
