<?php /** @var string $email @var string $error */ $accent = (string) setting('accent') ?>
<!DOCTYPE html>
<html lang="es-AR" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Ingresar al panel</title>
  <link rel="stylesheet" href="<?= asset('assets/icons/regular/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
  <style>:root { --accent: <?= e($accent) ?>; --on-accent: <?= App\Services\Brand::textOn($accent) ?>; }</style>
</head>
<body class="admin admin-login">
  <form class="panel" method="post" action="<?= url('/admin/ingresar') ?>">
    <?= csrf_field() ?>
    <div class="brand"><?= $this->partial('partials/brand') ?></div>
    <h1>Panel del local</h1>
    <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo', 'type' => 'email', 'value' => $email, 'attrs' => 'autocomplete="username" required']) ?>
    <?= $this->partial('partials/field', ['name' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'error' => $error, 'attrs' => 'autocomplete="current-password" required']) ?>
    <button class="btn btn-primary btn-block" type="submit">Ingresar</button>
  </form>
</body>
</html>
