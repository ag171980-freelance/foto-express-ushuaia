<?php /** Pantallas del panel sin ingresar. @var string $title @var string $content */ $accent = (string) setting('accent') ?>
<!DOCTYPE html>
<html lang="es-AR" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="<?= asset('assets/icons/regular/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
  <style>:root { --accent: <?= e($accent) ?>; --on-accent: <?= App\Services\Brand::textOn($accent) ?>; }</style>
</head>
<body class="admin admin-login">
  <?= $content ?>
</body>
</html>
