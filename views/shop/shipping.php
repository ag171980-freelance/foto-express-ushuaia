<?php
/** @var array $zones @var array<int, string[]> $readyTimes */
$address = app(App\Services\Settings::class)->fullAddress();
?>
<main>
  <section class="container env-hero">
    <div class="env-hero-copy">
      <?= $this->partial('partials/crumbs', ['items' => [['Envíos y retiro', null]]]) ?>
      <h1><?= e(setting('shipping_title')) ?></h1>
      <p class="lead"><?= e(setting('shipping_lead')) ?></p>
      <div class="hero-ctas">
        <a class="btn btn-primary" href="#domicilio"><?= icon('truck') ?>Costos de envío</a>
        <a class="btn btn-ghost" href="#retiro"><?= icon('storefront') ?>Retiro en el local</a>
      </div>
    </div>
    <?php if (setting('shipping_image')): ?><div class="env-hero-img"><img src="<?= asset((string) setting('shipping_image')) ?>" alt="" width="900" height="900"></div><?php endif ?>
  </section>

  <section class="section env-ship" id="domicilio">
    <div class="container env-ship-grid">
      <div class="env-ship-main reveal">
        <h2 class="h-section">Envío a domicilio</h2>
        <ul class="env-zones">
          <?php foreach ($zones as $z): ?>
            <li><?= icon('truck') ?><span class="ez-name"><strong><?= e($z['name']) ?></strong><small><?= e($z['detail']) ?></small></span><span class="ez-price"><?= $z['price'] ? money((int) $z['price']) : 'Gratis' ?></span></li>
          <?php endforeach ?>
        </ul>
        <?php if (setting('shipping_other')): ?><p class="lead"><?= e(setting('shipping_other')) ?></p><?php endif ?>
      </div>
      <?php if (setting('urgent_enabled')): ?>
      <aside class="env-urgent reveal d1" aria-labelledby="urgent-title">
        <?= icon('lightning') ?>
        <div class="big"><?= e(setting('urgent_time')) ?></div>
        <h3 id="urgent-title">¿Lo necesitás hoy?</h3>
        <p>Con el retiro urgente tus fotos están listas para retirar en <?= e(setting('urgent_time')) ?>, por <b><?= money((int) setting('urgent_price')) ?></b> extra por todo el pedido.</p>
      </aside>
      <?php endif ?>
    </div>
  </section>

  <section class="section env-pickup" id="retiro">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Retiro sin cargo</h2>
        <p class="lead">Elegís retiro en el carrito y pasás a buscar tu pedido sin costo.</p>
      </div>
      <div class="env-places">
        <article class="env-place reveal">
          <span class="tile-icon"><?= icon('storefront') ?></span>
          <h3>Nuestro local</h3>
          <p class="ep-address"><?= e($address) ?></p>
          <p class="ep-hours"><?= icon('clock') ?><?= e(setting('hours')) ?></p>
          <a class="btn btn-ghost btn-sm" href="<?= e(setting('maps_url')) ?>" target="_blank" rel="noopener"><i class="i-pin" aria-hidden="true"></i>Cómo llegar</a>
        </article>
      </div>
    </div>
  </section>

  <?php if ($readyTimes): ?>
  <section class="section" id="tiempos">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Cuándo está listo</h2>
        <p class="lead">Es el tiempo de producción. Si elegís envío, se suma lo que tarde en llegar.</p>
      </div>
      <ol class="env-times reveal d1">
        <?php foreach ($readyTimes as $hours => $names): ?>
          <li><b><?= $hours ?> hs</b><span><?= e(implode(', ', array_slice($names, 0, 5))) ?><?= count($names) > 5 ? ' y ' . (count($names) - 5) . ' más' : '' ?></span></li>
        <?php endforeach ?>
      </ol>
    </div>
  </section>
  <?php endif ?>

  <section class="section env-help" id="devoluciones">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Si algo llega mal</h2>
        <p class="lead"><?= e(setting('claims_lead')) ?></p>
      </div>
      <ol class="env-steps reveal d1">
        <?php foreach (array_filter(array_map('trim', explode("\n", (string) setting('claims_steps')))) as $step): ?><li><?= e($step) ?></li><?php endforeach ?>
      </ol>
    </div>
  </section>
</main>
