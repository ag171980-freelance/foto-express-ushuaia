<?php
/** @var string $title @var string $section @var string $content @var ?array $flash @var array $settingGroups @var int $openOrders @var int $unreadMessages */
$accent = (string) setting('accent');
$item = static function (string $path, string $label, string $iconName, string $id, int $count = 0) use ($section): string {
    return '<a href="' . url($path) . '"' . ($id === $section ? ' aria-current="page"' : '') . '>' . icon($iconName) . '<span>' . e($label) . '</span>'
        . ($count ? "<b class=\"nav-count\">$count</b>" : '') . '</a>';
};
?>
<!DOCTYPE html>
<html lang="es-AR" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($title) ?> | Panel</title>
  <link rel="stylesheet" href="<?= asset('assets/icons/regular/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
  <style>:root { --accent: <?= e($accent) ?>; --on-accent: <?= App\Services\Brand::textOn($accent) ?>; }</style>
</head>
<body class="admin">
  <header class="admin-top">
    <button class="icon-btn admin-menu" type="button" aria-expanded="false" aria-controls="admin-nav" aria-label="Menú"><?= icon('list') ?></button>
    <a class="brand" href="<?= url('/admin') ?>"><?= $this->partial('partials/brand') ?></a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/') ?>" target="_blank" aria-label="Ver la web"><?= icon('arrow-square-out') ?><span class="wide-only">Ver la web</span></a>
  </header>
  <div class="admin-body">
    <nav class="admin-nav" id="admin-nav" aria-label="Panel">
      <?= $item('/admin', 'Pedidos', 'package', 'pedidos', $openOrders) ?>
      <?= $item('/admin/ventas', 'Ventas', 'chart-bar', 'ventas') ?>
      <?= $item('/admin/consultas', 'Consultas', 'chat-text', 'consultas', $unreadMessages) ?>
      <?= $item('/admin/productos', 'Productos', 'images', 'productos') ?>
      <?= $item('/admin/categorias', 'Categorías', 'folders', 'categorias') ?>
      <h2>Promociones y envíos</h2>
      <?= $item('/admin/lista/descuentos', 'Descuentos', 'percent', 'lista-descuentos') ?>
      <?= $item('/admin/lista/cupones', 'Cupones', 'ticket', 'lista-cupones') ?>
      <?= $item('/admin/lista/envios', 'Zonas de envío', 'truck', 'lista-envios') ?>
      <h2>Contenido</h2>
      <?php foreach ($settingGroups as $key => $group): ?><?= $item($group['path'] ?? "/admin/contenido/$key", $group['title'], $group['icon'], "contenido-$key") ?><?php endforeach ?>
      <?= $item('/admin/lista/preguntas', 'Preguntas frecuentes', 'question', 'lista-preguntas') ?>
      <h2>Mi acceso</h2>
      <?= $item('/admin/clave', 'Contraseña', 'key', 'clave') ?>
      <form method="post" action="<?= url('/admin/salir') ?>"><?= csrf_field() ?><button type="submit"><?= icon('sign-out') ?><span>Salir</span></button></form>
    </nav>
    <main class="admin-main" tabindex="-1">
      <?php if ($flash): ?><p class="admin-flash is-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php endif ?>
      <?php if ($errors ?? []): ?><p class="admin-flash is-error" role="alert">No se guardó: revisá los datos marcados.</p><?php endif ?>
      <?= $content ?>
    </main>
  </div>
  <script type="importmap"><?= js_import_map() ?></script>
  <script type="module" src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
