<?php
/** @var array $tiers @var array $product @var string $lead @var string[] $details @var array $related @var int $maxPercent */
$specs = array_filter(array_map(static fn ($line) => array_map('trim', explode(':', $line, 2)), explode("\n", $product['specs'])), static fn ($s) => count($s) === 2);
if ($product['ready_hours'] > 0) {
    $specs[] = ['Listo en', "{$product['ready_hours']} hs hábiles"];
}
$hasPrices = (bool) array_filter(array_column($product['options'], 'price'), static fn ($p) => $p !== null);
$swatches = [
    'Azul' => '#2f5aa8', 'Blanco' => '#f6f6f4', 'Celeste' => '#8fc7e8', 'Gris' => '#9b9ba1', 'Madera' => '#a8743f', 'Madera clara' => '#d8b07a',
    'Madera oscura' => '#5b3a24', 'Negro' => '#1d1c20', 'Rojo' => '#c62032', 'Rosa' => '#f2a9c2', 'Verde' => '#3d9a5b',
];
$perUnit = $product['photo_mode'] === 'fixed' ? (int) $product['photos_per_unit'] : 0;
?>
<main class="container" id="product" data-slug="<?= e($product['slug']) ?>">
  <?= $this->partial('partials/crumbs', ['items' => [[$product['category_name'], "/categoria/{$product['category_slug']}"], [$product['title'], null]]]) ?>

  <div class="pd">
    <section class="pd-gallery" aria-label="Fotos del producto">
      <div class="pd-main"><?php if ($product['image']): ?><img id="pd-main-img" src="<?= asset($product['image']) ?>" alt="<?= e($product['title']) ?>" width="900" height="900"><?php endif ?></div>
      <?php if (count($product['images']) > 1): ?>
        <div class="pd-thumbs" id="pd-thumbs">
          <?php foreach ($product['images'] as $i => $image): ?>
            <button type="button" data-src="<?= asset($image['path']) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Ver foto <?= $i + 1 ?>"><img src="<?= asset($image['path']) ?>" alt="" loading="lazy" width="120" height="120"></button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </section>

    <div class="pd-buy">
      <h1><?= e($product['title']) ?></h1>
      <div class="pd-price"><span class="price" id="pd-price"><?= money((int) $product['price']) ?></span><span class="muted">por unidad</span></div>
      <?php if ($lead): ?><p class="pd-lead"><?= e($lead) ?></p><?php endif ?>

      <form class="panel" id="pd-form" novalidate>
        <?php if ($product['options']): ?>
          <fieldset class="cfg-block pd-opts">
            <legend class="cfg-label"><span><?= e($product['option_label']) ?></span><span id="pd-opt-value"></span></legend>
            <div class="<?= $hasPrices ? 'size-chips' : 'swatches' ?>">
              <?php foreach ($product['options'] as $i => $option): ?>
                <label class="<?= $hasPrices ? 'size-chip' : 'swatch' ?>">
                  <input type="radio" name="option" value="<?= e($option['label']) ?>"<?= $i === 0 ? ' checked' : '' ?>>
                  <?php if ($hasPrices): ?>
                    <strong><?= e($option['label']) ?></strong><span><?= money((int) ($option['price'] ?? $product['price'])) ?></span>
                  <?php else: ?>
                    <?php if (isset($swatches[$option['label']])): ?><span class="sw-dot" style="--sw:<?= $swatches[$option['label']] ?>" aria-hidden="true"></span><?php endif ?><?= e($option['label']) ?>
                  <?php endif ?>
                </label>
              <?php endforeach ?>
            </div>
          </fieldset>
        <?php endif ?>

        <?php if ($product['photo_mode'] !== 'none'): ?>
          <section class="cfg-block pd-photos" aria-labelledby="pd-photos-title">
            <div class="cfg-label"><span id="pd-photos-title"><?= $perUnit ? "Tus $perUnit fotos" : 'Tus fotos' ?></span><span id="photo-count"></span></div>
            <p class="pd-hint"><?= $perUnit ? "Cada unidad lleva $perUnit fotos. Quedan mejor si todas tienen la misma orientación." : 'Cada foto que subas es una unidad. Con + y - elegís cuántas querés de cada una.' ?></p>
            <label class="dropzone compact" id="dropzone" for="file-input">
              <span class="dz-icon"><?= icon('upload-simple') ?></span>
              <h2>Elegir fotos</h2>
            </label>
            <input id="file-input" type="file" accept="image/*,.heic,.heif" multiple class="sr-only">
            <div class="upload-status" id="upload-status" role="status" hidden></div>
            <div class="pd-photo-list" id="photo-grid"></div>
          </section>
        <?php endif ?>

        <?php if ($product['photo_mode'] !== 'each'): ?>
          <div class="cfg-block pd-qty">
            <label class="cfg-label" for="qty">Cantidad</label>
            <span class="stepper stepper-lg">
              <button type="button" data-qty="-1" aria-label="Uno menos"><?= icon('minus') ?></button>
              <input id="qty" type="number" min="1" max="99" value="1" inputmode="numeric">
              <button type="button" data-qty="1" aria-label="Uno más"><?= icon('plus') ?></button>
            </span>
          </div>
        <?php endif ?>

        <div class="buy-sum" id="buy-sum" aria-live="polite"></div>
        <div class="config-actions">
          <button class="btn btn-primary btn-block" type="submit" id="add-btn"><?= icon('shopping-bag') ?><span>Agregar al carrito</span></button>
          <a class="btn btn-ghost btn-block" href="<?= url('/carrito') ?>" id="go-cart" hidden>Ir al carrito</a>
        </div>
      </form>

      <ul class="pd-perks">
        <?php if ($product['has_volume_discount'] && $tiers): ?><li><?= icon('tag') ?><span>Desde <?= (int) $tiers[0]['min_qty'] ?> copias<?= $product['options'] ? ' del mismo ' . e(lc_first($product['option_label'])) : '' ?> pagás <?= (int) $tiers[0]['percent'] ?>% menos.</span></li><?php endif ?>
        <?php if ($product['ready_hours'] > 0): ?><li><?= icon('clock') ?><span>Listo en <?= (int) $product['ready_hours'] ?> hs.</span></li><?php endif ?>
        <li><?= icon('storefront') ?><span>Retiro en sucursal: <?= e(app(App\Services\Settings::class)->fullAddress()) ?>.<?= has_shipping() ? ' También hacemos envíos.' : '' ?></span></li>
        <?php if (setting('min_order')): ?><li><?= icon('receipt') ?><span>Compra mínima del pedido: <?= money((int) setting('min_order')) ?>, sumando fotos y productos.</span></li><?php endif ?>
      </ul>
    </div>
  </div>

  <section class="spec pd-spec<?= $specs ? '' : ' no-specs' ?>" aria-labelledby="spec-title">
    <div class="pd-spec-text">
      <h2 class="h-section" id="spec-title">Detalle del producto</h2>
      <?php if ($details): ?><div class="pd-feats"><?= paragraphs(implode("\n", $details)) ?></div><?php endif ?>
      <?php if (whatsapp_url()): ?><a class="pd-ask" href="<?= e(whatsapp_url("Hola, quiero consultar por {$product['title']}.")) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>¿Tenés una duda? Escribinos</a><?php endif ?>
    </div>
    <?php if ($specs): ?><dl><?php foreach ($specs as [$name, $value]): ?><div><dt><?= e($name) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach ?></dl><?php endif ?>
  </section>

  <?php if ($related): ?>
  <section class="pd-related" aria-labelledby="rel-title">
    <div class="pd-rel-head">
      <h2 id="rel-title">Más en <?= e($product['category_name']) ?></h2>
      <a class="link-arrow" href="<?= url("/categoria/{$product['category_slug']}") ?>">Ver todos<?= icon('arrow-right') ?></a>
    </div>
    <div class="products is-grid">
      <?php foreach ($related as $p): ?><?= $this->partial('partials/product-card', ['product' => $p, 'maxPercent' => $maxPercent]) ?><?php endforeach ?>
    </div>
  </section>
  <?php endif ?>
</main>
