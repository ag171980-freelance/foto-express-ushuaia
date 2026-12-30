<?php /** @var array $product */ ?>
<main class="container" id="prints" data-slug="<?= e($product['slug']) ?>">
  <?= $this->partial('partials/crumbs', ['items' => [[$product['category_name'], "/categoria/{$product['category_slug']}"], [$product['name'], null]]]) ?>

  <div class="product-head">
    <div>
      <h1 id="p-title"><?= e($product['title']) ?></h1>
      <div class="product-badges" id="p-badges"></div>
    </div>
    <div class="product-price">
      <div class="price" id="p-price"><?= money((int) $product['price']) ?> <small>por copia</small></div>
      <div class="price-from" id="p-from"></div>
    </div>
  </div>

  <div class="studio">
    <section class="panel" aria-labelledby="photos-title">
      <div class="panel-title">
        <h2 id="photos-title">Tus fotos</h2>
        <span class="muted photo-count" id="photo-count"></span>
      </div>
      <label class="dropzone" id="dropzone" for="file-input">
        <span class="dz-icon"><?= icon('upload-simple') ?></span>
        <h2>Arrastrá tus fotos o tocá para elegirlas</h2>
        <p>JPG, PNG o HEIC, desde el celular o la compu. Se suben en su calidad original.</p>
        <span class="dz-actions"><span class="btn btn-primary btn-sm">Elegir fotos</span></span>
      </label>
      <input id="file-input" type="file" accept="image/*,.heic,.heif" multiple class="sr-only">
      <div class="upload-status" id="upload-status" role="status" hidden></div>
      <div class="photo-grid" id="photo-grid"></div>
      <div class="bulk-row" id="bulk-row" hidden>
        <span class="muted">La vista previa muestra cómo queda el corte en el tamaño elegido.</span>
        <button class="link-btn" type="button" id="clear-photos">Quitar todas</button>
      </div>
    </section>

    <aside class="config">
      <form class="panel" id="config" novalidate>
        <div class="cfg-block">
          <div class="cfg-label">Tamaño <span id="cfg-size-label"></span></div>
          <div class="size-chips" id="size-chips"></div>
        </div>
        <div class="cfg-block">
          <div class="cfg-label">Papel <span id="paper-note"></span></div>
          <div class="seg">
            <label><input type="radio" name="paper" value="lustre" checked><strong>Lustre</strong><span>Menos reflejos y huellas</span></label>
            <label><input type="radio" name="paper" value="brillo"><strong>Brillo</strong><span>Colores más intensos</span></label>
          </div>
        </div>
        <div class="cfg-block" id="border-block">
          <div class="cfg-label">Borde</div>
          <div class="seg">
            <label><input type="radio" name="border" value="sin" checked><strong>Sin borde</strong><span>La foto ocupa todo el papel</span></label>
            <label><input type="radio" name="border" value="con"><strong>Con borde</strong><span>Margen blanco alrededor</span></label>
          </div>
        </div>
        <div class="disc-info" id="ladder-block" hidden>
          <div class="disc-head">
            <?= icon('tag', true) ?>
            <div><strong>Descuento automático</strong><span id="disc-sub"></span></div>
          </div>
          <div class="disc-track" id="ladder" aria-hidden="true"></div>
          <p class="ladder-note" id="ladder-note"></p>
        </div>
        <div class="buy-sum" id="buy-sum" aria-live="polite"></div>
        <div class="config-actions">
          <button class="btn btn-primary btn-block" type="submit" id="add-btn" disabled><?= icon('shopping-bag') ?><span>Agregar al carrito</span></button>
          <a class="btn btn-ghost btn-block" href="<?= url('/carrito') ?>" id="go-cart" hidden>Ir al carrito</a>
        </div>
      </form>
    </aside>
  </div>

  <section class="spec" aria-labelledby="spec-title">
    <div class="spec-text">
      <h2 class="h-section" id="spec-title">Detalle del producto</h2>
      <div class="pd-feats" id="spec-desc"><?= paragraphs($product['description']) ?></div>
      <div class="other-sizes" id="other-sizes"></div>
    </div>
    <dl id="spec-list"></dl>
  </section>
</main>
