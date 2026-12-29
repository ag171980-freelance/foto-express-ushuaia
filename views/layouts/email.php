<?php /** @var string $subject @var string $content */ ?>
<!DOCTYPE html>
<html lang="es-AR">
<head><meta charset="utf-8"><title><?= e($subject) ?></title></head>
<body style="margin:0;background:#f3f3f5;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#19171c">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:100%;background:#fff;border-radius:12px">
      <tr><td style="padding:28px">
        <p style="margin:0 0 20px;font-weight:bold"><?= e(setting('name')) ?></p>
        <?= $content ?>
      </td></tr>
      <tr><td style="padding:16px 28px;border-top:1px solid #e9e9ee;font-size:14px;color:#5b5866">
        <?= e(app(App\Services\Settings::class)->fullAddress()) ?><br><?= e(setting('hours')) ?><?= setting('phone') ? '<br>' . e(setting('phone')) : '' ?>
      </td></tr>
    </table>
  </td></tr></table>
</body>
</html>
