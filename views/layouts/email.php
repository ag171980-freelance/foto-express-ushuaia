<?php
/** @var string $subject @var string $content @var ?string $preview Lo que se lee al lado del asunto, en la bandeja de entrada */
$logo = app(App\Services\EmailImages::class)->logo();
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($subject) ?></title>
  <style>@media (max-width: 480px) { .pad { padding-left: 18px !important; padding-right: 18px !important; } .step { font-size: 11px !important; } }</style>
</head>
<body style="margin:0;background:#f3f3f5;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#19171c">
  <?php if (!empty($preview)): ?><!--visual--><div style="display:none;max-height:0;overflow:hidden"><?= e($preview) ?><?= str_repeat('&#847;&zwnj;&nbsp;', 80) ?></div><!--/visual--><?php endif ?>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f3f3f5"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="560" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="width:100%;max-width:560px;background:#ffffff;border-radius:16px">
      <tr><td class="pad" style="padding:20px 28px;border-bottom:1px solid #e9e9ee">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
          <?php if ($logo): ?><td style="padding-right:12px"><img src="<?= $logo ?>" alt="" width="48" height="48" style="display:block;border:0;border-radius:10px"></td><?php endif ?>
          <td style="font-size:17px;font-weight:bold"><?= e(setting('name')) ?></td>
        </tr></table>
      </td></tr>
      <tr><td class="pad" style="padding:28px"><?= $content ?></td></tr>
      <tr><td class="pad" style="padding:18px 28px 22px;border-top:1px solid #e9e9ee;font-size:14px;color:#5b5866">
        <?= e(app(App\Services\Settings::class)->fullAddress()) ?><br><?= e(setting('hours')) ?><?= setting('phone') ? '<br>' . e(setting('phone')) : '' ?>
      </td></tr>
    </table>
  </td></tr></table>
</body>
</html>
