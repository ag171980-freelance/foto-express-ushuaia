<?php
/** @var string $title @var string $section @var string $content @var ?array $flash @var array $user @var array $settingGroups @var int $openOrders @var int $unreadMessages */
use App\Services\AdminRole;
use App\Services\Permission;

$accent = (string) setting('accent');
$role = AdminRole::from($user['role']);
$item = static function (string $path, string $label, string $iconName, string $id, int $count = 0) use ($section): string {
    return '<a href="' . url($path) . '"' . ($id === $section ? ' aria-current="page"' : '') . '>' . icon($iconName) . '<span>' . e($label) . '</span>'
        . ($count ? "<b class=\"nav-count\">$count</b>" : '') . '</a>';
};
// Solo lo que esta cuenta puede abrir. El control de verdad está en Kernel.
$contentAccess = ['local' => Permission::Store, 'ventas' => Permission::Terms, 'pagos' => Permission::Payments];
$contentLinks = [];
foreach ($settingGroups as $key => $group) {
    if (admin_can($contentAccess[$key] ?? Permission::Pages)) {
        $contentLinks[] = $item($group['path'] ?? "/admin/contenido/$key", $group['title'], $group['icon'], "contenido-$key");
    }
}
$menu = [
    '' => array_filter([
        admin_can(Permission::Orders) ? $item('/admin', 'Pedidos', 'package', 'pedidos', $openOrders) : '',
        admin_can(Permission::Sales) ? $item('/admin/ventas', 'Ventas', 'chart-bar', 'ventas') : '',
        admin_can(Permission::Messages) ? $item('/admin/consultas', 'Consultas', 'chat-text', 'consultas', $unreadMessages) : '',
        admin_can(Permission::Products) ? $item('/admin/productos', 'Productos', 'images', 'productos') . $item('/admin/categorias', 'Categorías', 'folders', 'categorias') : '',
    ]),
    'Promociones y envíos' => array_filter([
        admin_can(Permission::Promotions) ? $item('/admin/lista/descuentos', 'Descuentos', 'percent', 'lista-descuentos') . $item('/admin/lista/cupones', 'Cupones', 'ticket', 'lista-cupones') : '',
        admin_can(Permission::Zones) ? $item('/admin/lista/envios', 'Zonas de envío', 'truck', 'lista-envios') : '',
    ]),
    'Contenido' => array_filter([
        ...$contentLinks,
        admin_can(Permission::Pages) ? $item('/admin/lista/preguntas', 'Preguntas frecuentes', 'question', 'lista-preguntas') : '',
    ]),
    'Equipo' => $role === AdminRole::Super ? [$item('/admin/cuentas', 'Cuentas', 'users-three', 'cuentas')] : [],
];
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
      <div class="nav-links">
      <?php foreach ($menu as $heading => $links): ?>
        <?php if (!$links) { continue; } ?>
        <?php if ($heading !== ''): ?><h2><?= e($heading) ?></h2><?php endif ?>
        <?= implode('', $links) ?>
      <?php endforeach ?>
      </div>
      <?php $isOpen = $section === 'clave' ?>
      <div class="nav-account">
        <div class="nav-more<?= $isOpen ? ' is-open' : '' ?>" id="nav-more"<?= $isOpen ? '' : ' hidden' ?>><div><?= $item('/admin/clave', 'Cambiar contraseña', 'key', 'clave') ?></div></div>
        <div class="nav-me">
          <button class="nav-user" type="button" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-controls="nav-more"><?= icon('user-circle') ?><span><b title="<?= e($user['name']) ?>"><?= e($user['name']) ?></b><small><?= $role->label() ?></small></span><?= icon('caret-up') ?></button>
          <form method="post" action="<?= url('/admin/salir') ?>"><?= csrf_field() ?><button class="nav-exit" type="submit" title="Salir" aria-label="Salir"><?= icon('sign-out') ?></button></form>
        </div>
      </div>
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
