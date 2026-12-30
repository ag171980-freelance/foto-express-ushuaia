<?php
/** @var array $category @var array $categories @var array $products @var int $total @var string $sort @var int $pageNumber @var int $pages @var int $maxPercent */
$sorts = ['popularidad' => 'Más populares', 'novedades' => 'Más nuevos', 'precio-asc' => 'Menor precio', 'precio-desc' => 'Mayor precio', 'nombre' => 'Nombre'];
$pageUrl = static fn (int $n): string => url("/categoria/{$category['slug']}?" . http_build_query(['orden' => $sort, 'pag' => $n]));
?>
<main class="container catalog">
  <?= $this->partial('partials/crumbs', ['items' => [['Productos', null], [$category['name'], null]]]) ?>
  <div class="cat-head">
    <h1><?= e($category['name']) ?></h1>
    <p class="lead"><?= e($category['intro']) ?></p>
  </div>

  <?php if (count(array_filter(array_column($categories, 'product_count'))) > 1): ?>
  <nav class="cat-tabs" aria-label="Categorías">
    <?php foreach ($categories as $c): ?>
      <?php if ($c['product_count'] > 0): ?>
        <a href="<?= url("/categoria/{$c['slug']}") ?>"<?= $c['id'] === $category['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?><span><?= (int) $c['product_count'] ?></span></a>
      <?php endif ?>
    <?php endforeach ?>
  </nav>
  <?php endif ?>

  <div class="cat-toolbar" role="region" aria-label="Ordenar y mostrar">
    <form class="tb-group" method="get" id="sort-form">
      <label class="tb-field"><span>Ordenar por</span>
        <select class="select" name="orden">
          <?php foreach ($sorts as $key => $label): ?><option value="<?= $key ?>"<?= $key === $sort ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?>
        </select>
      </label>
      <noscript><button class="btn btn-ghost btn-sm">Ordenar</button></noscript>
    </form>
    <div class="tb-group">
      <span class="tb-count" aria-live="polite"><?= plural($total, 'producto', 'productos') ?></span>
      <div class="tb-view" role="group" aria-label="Vista">
        <button class="tb-btn" type="button" data-view="grid" aria-pressed="true" aria-label="Ver en grilla"><?= icon('squares-four') ?></button>
        <button class="tb-btn" type="button" data-view="list" aria-pressed="false" aria-label="Ver en lista"><?= icon('list-bullets') ?></button>
      </div>
    </div>
  </div>

  <div id="cat-results" tabindex="-1">
  <div class="products is-grid" id="products">
    <?php foreach ($products as $product): ?><?= $this->partial('partials/product-card', ['product' => $product, 'maxPercent' => $maxPercent]) ?><?php endforeach ?>
  </div>
  <?php if (!$products): ?><p class="muted">Todavía no hay productos en esta categoría.</p><?php endif ?>

  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Páginas">
      <?php for ($n = 1; $n <= $pages; $n++): ?><a class="tb-btn pg-num" href="<?= e($pageUrl($n)) ?>"<?= $n === $pageNumber ? ' aria-current="page"' : '' ?> aria-label="Página <?= $n ?>"><?= $n ?></a><?php endfor ?>
    </nav>
  <?php endif ?>
  </div>
</main>
