<?php
/** @var string $page @var bool $minimal @var string $currentCategory */
$customer = app(App\Services\CustomerAuth::class)->user();
$categories = $minimal ? [] : app(App\Repositories\CategoryRepository::class)->all();
$categories = array_filter($categories, static fn ($c) => $c['product_count'] > 0);
$links = [['/#precios', 'Precios', ''], ['/envios', has_shipping() ? 'Envíos' : 'Retiro', 'shipping'], ['/ayuda', 'Ayuda', 'help'], ['/contacto', 'Contacto', 'contact']];
$current = static fn (bool $is): string => $is ? ' aria-current="page"' : '';
?>
<header class="site-header" id="site-header">
  <div class="container header-row">
    <a class="brand" href="<?= url('/') ?>" aria-label="<?= e(setting('name')) ?>, inicio"><?= $this->partial('partials/brand') ?></a>

    <?php if ($minimal): ?>
      <?php if ($page !== 'order'): ?><div class="header-secure"><?= icon('lock-simple') ?> <span>Compra segura</span></div><?php endif ?>
      <div class="header-actions">
        <button class="icon-btn" id="theme-toggle" type="button" aria-label="Cambiar entre modo claro y oscuro"><?= icon('moon') ?></button>
      </div>
    <?php else: ?>
      <nav class="main-nav" aria-label="Principal">
        <?php if (count($categories) > 1): ?>
        <div class="nav-drop">
          <button class="nav-drop-btn" type="button" aria-expanded="false" aria-controls="nav-drop-panel"<?= $currentCategory ? ' data-current' : '' ?>>Productos<?= icon('caret-down') ?></button>
          <div class="nav-drop-panel" id="nav-drop-panel" hidden>
            <?php foreach ($categories as $c): ?>
              <a href="<?= url("/categoria/{$c['slug']}") ?>"<?= $current($c['slug'] === $currentCategory) ?>><?= e($c['name']) ?></a>
            <?php endforeach ?>
          </div>
        </div>
        <?php else: foreach ($categories as $c): ?>
          <a href="<?= url("/categoria/{$c['slug']}") ?>"<?= $current($c['slug'] === $currentCategory) ?>><?= e($c['name']) ?></a>
        <?php endforeach; endif ?>
        <?php foreach ($links as [$href, $label, $id]): ?>
          <a href="<?= url($href) ?>"<?= $current($id !== '' && $id === $page) ?>><?= $label ?></a>
        <?php endforeach ?>
      </nav>

      <div class="header-actions">
        <button class="icon-btn" id="theme-toggle" type="button" aria-label="Cambiar entre modo claro y oscuro"><?= icon('moon') ?></button>
        <?php if ($customer): ?>
          <div class="user-menu">
            <button class="icon-btn user-btn" type="button" aria-expanded="false" aria-label="Mi cuenta"><?= icon('user-circle') ?><span class="hide-sm">Hola, <?= e($customer['first_name']) ?></span></button>
            <div class="user-pop" hidden>
              <a href="<?= url('/cuenta') ?>"<?= $current($page === 'account') ?>>Mi cuenta</a>
              <a href="<?= url('/cuenta#pedidos') ?>">Mis pedidos</a>
              <form method="post" action="<?= url('/salir') ?>"><?= csrf_field() ?><button type="submit">Cerrar sesión</button></form>
            </div>
          </div>
        <?php else: ?>
          <a class="icon-btn" href="<?= url('/ingresar') ?>" aria-label="Ingresar a mi cuenta"<?= $current($page === 'auth') ?>><?= icon('user') ?><span class="hide-sm">Ingresar</span></a>
        <?php endif ?>
        <a class="icon-btn cart-btn" href="<?= url('/carrito') ?>" aria-label="Carrito"><?= icon('shopping-bag') ?><span class="cart-count" data-cart-count hidden>0</span></a>
        <a class="btn btn-primary btn-sm hide-md" href="<?= url('/revelar') ?>">Subir fotos</a>
        <button class="icon-btn nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-nav"><span class="burger" aria-hidden="true"><span></span><span></span><span></span></span></button>
      </div>
    <?php endif ?>
  </div>

  <?php if (!$minimal): ?>
    <div class="mobile-nav" id="mobile-nav" hidden>
      <div class="container">
        <div class="mnav-group">
          <?php if (count($categories) > 1): ?><span class="mnav-title">Productos</span><?php endif ?>
          <?php foreach ($categories as $c): ?>
            <a href="<?= url("/categoria/{$c['slug']}") ?>"<?= $current($c['slug'] === $currentCategory) ?>><?= e($c['name']) ?></a>
          <?php endforeach ?>
        </div>
        <?php foreach ($links as [$href, $label]): ?><a href="<?= url($href) ?>"><?= $label ?></a><?php endforeach ?>
        <a class="btn btn-primary" href="<?= url('/revelar') ?>">Subir fotos</a>
      </div>
    </div>
  <?php endif ?>
</header>
