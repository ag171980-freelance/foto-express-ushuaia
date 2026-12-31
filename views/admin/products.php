<?php
/** @var array $products @var array $categories @var ?array $selected La categoría elegida, o null si se ven todas */
$slug = $selected['slug'] ?? '';
$canEdit = admin_can(App\Services\Permission::ProductsEdit);
$total = array_sum(array_column($categories, 'total_count'));
?>
<div class="admin-head">
  <h1>Productos</h1>
  <?php if ($canEdit): ?>
  <div class="admin-badges">
    <a class="btn btn-ghost" href="<?= url('/admin/productos/nuevo?tipo=tamano&categoria=' . $slug) ?>"><?= icon('plus') ?>Tamaño de copia</a>
    <a class="btn btn-primary" href="<?= url('/admin/productos/nuevo?categoria=' . $slug) ?>"><?= icon('plus') ?>Producto</a>
  </div>
  <?php endif ?>
</div>

<nav class="admin-tabs" aria-label="Filtrar por categoría">
  <a href="<?= url('/admin/productos') ?>"<?= $selected ? '' : ' aria-current="page"' ?>>Todas <span><?= $total ?></span></a>
  <?php foreach ($categories as $category): ?>
    <a href="<?= url("/admin/productos?categoria={$category['slug']}") ?>"<?= $category['slug'] === $slug ? ' aria-current="page"' : '' ?>><?= e($category['name']) ?> <span><?= (int) $category['total_count'] ?></span></a>
  <?php endforeach ?>
</nav>

<?php foreach ($selected ? [$selected] : $categories as $category): ?>
  <?php $items = array_filter($products, static fn ($p) => $p['category_id'] === $category['id']) ?>
  <section class="admin-block">
    <h2><?= e($category['name']) ?></h2>
    <?php if (!$items): ?><p class="muted">Sin productos. Mientras esté vacía, no aparece en el menú.</p><?php else: ?>
    <div class="table-wrap">
      <table class="admin-table is-compact">
        <thead><tr><th>Producto</th><th class="num">Precio</th><th>En la tienda</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($items as $p): ?>
            <tr<?= $p['is_active'] ? '' : ' class="is-off"' ?>>
              <td><div class="admin-product"><?php if ($p['image']): ?><img src="<?= asset($p['image']) ?>" alt="" width="44" height="44" loading="lazy"><?php endif ?><?php if ($canEdit): ?><a class="row-link" href="<?= url("/admin/productos/{$p['id']}") ?>"><?= e($p['title']) ?></a><?php else: ?><b><?= e($p['title']) ?></b><?php endif ?></div></td>
              <td class="num"><?= money((int) $p['price']) ?></td>
              <td><?= $p['is_active'] ? 'Visible' : 'Oculto' ?></td>
              <td class="num"><?php if ($canEdit): ?><form method="post" action="<?= url("/admin/productos/{$p['id']}/visible") ?>"><?= csrf_field() ?><input type="hidden" name="categoria" value="<?= e($slug) ?>"><button class="link-btn" type="submit"><?= $p['is_active'] ? 'Ocultar' : 'Mostrar' ?></button></form><?php endif ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php endif ?>
  </section>
<?php endforeach ?>
