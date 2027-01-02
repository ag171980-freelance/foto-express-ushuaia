<?php
/** Ícono grande, título y bajada. @var string $icon @var string $tone ok, warn, off o vacío (color del local) @var string $title @var ?string $lead */
$accent = (string) setting('accent');
[$fill, $ink, $halo] = match ($tone ?? '') {
    'ok' => ['#1f9d55', '#ffffff', '#d5efdf'],
    'off' => ['#5b5866', '#ffffff', '#e9e9ee'],
    'warn' => ['#c4001a', '#ffffff', '#fde7ea'],
    default => [$accent, App\Services\Brand::textOn($accent), '#e9e9ee'],
};
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="text-align:center;padding-bottom:22px">
  <!--visual--><img src="<?= app(App\Services\EmailImages::class)->icon($icon, 84, $fill, $ink, $halo) ?>" alt="" width="84" height="84" style="display:inline-block;border:0"><!--/visual-->
  <h1 style="font-size:25px;line-height:1.2;margin:12px 0 0"><?= e($title) ?></h1>
  <?php if (!empty($lead)): ?><p style="margin:10px 0 0;color:#5b5866"><?= e($lead) ?></p><?php endif ?>
</td></tr></table>
