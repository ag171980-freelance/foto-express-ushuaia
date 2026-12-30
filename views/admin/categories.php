<?php /** @var array $categories */ ?>
<div class="admin-head">
  <div><h1>Categorías</h1><p class="muted">Agrupan los productos en el menú de la tienda.</p></div>
  <a class="btn btn-primary" href="<?= url('/admin/categorias/nueva') ?>"><?= icon('plus') ?>Nueva categoría</a>
</div>
<?php if ($categories): ?>
  <div class="table-wrap">
    <table class="admin-table is-stack">
      <thead><tr><th>Categoría</th><th>En la tienda</th><th class="num">Orden</th><th class="num">Productos</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $category): ?>
          <tr<?= $category['product_count'] ? '' : ' class="is-off"' ?>>
            <td><a class="row-link" href="<?= url("/admin/categorias/{$category['id']}") ?>"><?= e($category['name']) ?></a><small><?= e($category['intro']) ?></small></td>
            <td data-label="En la tienda"><?= $category['product_count'] ? 'Visible' : 'No aparece: sin productos a la venta' ?></td>
            <td class="num" data-label="Orden"><?= (int) $category['position'] ?></td>
            <td class="num" data-label="Productos"><a href="<?= url("/admin/productos?categoria={$category['slug']}") ?>">Ver <?= (int) $category['total_count'] ?></a></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <p class="panel muted">Todavía no hay categorías. Creá una para poder cargar productos.</p>
<?php endif ?>
