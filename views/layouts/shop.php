<?php
/** @var string $title @var string $content @var string $page @var array $shopData */
$name = (string) setting('name');
$accent = (string) setting('accent');
$onAccent = App\Services\Brand::textOn($accent);
$notice = (string) setting('notice');
$page ??= '';
$logo = (string) setting('logo');
?>
<!DOCTYPE html>
<html lang="es-AR" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e($name) ?></title>
  <?php if (!empty($description)): ?><meta name="description" content="<?= e($description) ?>"><?php endif ?>

  <?php if (!empty($noIndex)): ?><meta name="robots" content="noindex"><?php endif ?>

  <link rel="icon" href="<?= $logo ? asset($logo) : e(App\Services\Brand::faviconDataUri((string) setting('initials'), $accent, $onAccent)) ?>">
  <link rel="preload" href="<?= url('/assets/fonts/archivo-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/icons/regular/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/icons/fill/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/shop.css') ?>">
  <style>:root { --accent: <?= e($accent) ?>; --on-accent: <?= $onAccent ?>; --accent-on-ink: <?= $onAccent === '#19171c' ? e($accent) : 'color-mix(in srgb, ' . e($accent) . ' 40%, #fcfcfd)' ?>; }</style>
  <script src="<?= asset('assets/js/theme.js') ?>"></script>
</head>
<body data-page="<?= e($page) ?>">
  <?php if ($notice !== ''): ?><p class="site-notice"><?= e($notice) ?></p><?php endif ?>

  <?= $this->partial('partials/header', ['page' => $page, 'minimal' => $minimalHeader ?? false, 'currentCategory' => $currentCategory ?? ($category['slug'] ?? '')]) ?>

  <?= $content ?>

  <?php if (empty($minimalHeader) && empty($hideFooter)): ?>
    <?= $this->partial('partials/footer') ?>
    <?php if (whatsapp_url() && in_array($page, ['home', 'category', 'shipping', 'help'], true)): ?>
      <a class="wa-float" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener" aria-label="Escribinos por WhatsApp"><i class="i-wa" aria-hidden="true"></i></a>
    <?php endif ?>
  <?php endif ?>

  <?php if (!setting('store_open')): ?><?= $this->partial('partials/store-closed') ?><?php endif ?>

  <script type="application/json" id="shop-data"><?= json_encode($shopData ?? app(App\Services\ShopData::class)->basic(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script type="importmap"><?= js_import_map() ?></script>
  <script type="module" src="<?= asset('assets/js/main.js') ?>"></script>
</body>
</html>
