<?php
/** @var array $zones @var array<array{0: string, 1: string}> $readyTimes */
$address = app(App\Services\Settings::class)->fullAddress();
?>
<main>
  <section class="container env-hero">
    <div class="env-hero-copy">
      <?= $this->partial('partials/crumbs', ['items' => [[$zones ? 'Envíos y retiro' : 'Retiro en sucursal', null]]]) ?>
      <h1><?= e(setting('shipping_title')) ?></h1>
      <p class="lead"><?= e(setting('shipping_lead')) ?></p>
      <div class="hero-ctas">
        <?php if ($zones): ?>
          <a class="btn btn-primary" href="#domicilio"><?= icon('truck') ?>Costos de envío</a>
          <a class="btn btn-ghost" href="#retiro"><?= icon('storefront') ?>Retiro en sucursal</a>
        <?php else: ?>
          <a class="btn btn-primary" href="<?= url('/revelar') ?>"><?= icon('upload-simple') ?>Subir fotos</a>
          <a class="btn btn-ghost" href="#tiempos">Cuándo están listas</a>
        <?php endif ?>
      </div>
    </div>
    <?php if (setting('shipping_image')): ?><div class="env-hero-img"><img src="<?= asset((string) setting('shipping_image')) ?>" alt="" width="900" height="900"></div><?php endif ?>
  </section>

  <?php if ($zones): ?>
  <section class="section env-ship" id="domicilio">
    <div class="container env-ship-grid">
      <div class="env-ship-main reveal">
        <h2 class="h-section">Envíos</h2>
        <ul class="env-zones">
          <?php foreach ($zones as $z): ?>
            <li><?= icon('truck') ?><span class="ez-name"><strong><?= e($z['name']) ?></strong><small><?= e($z['detail']) ?></small></span><span class="ez-price"><?= money((int) $z['price']) ?></span></li>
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
  <?php endif ?>

  <section class="section env-pickup" id="retiro">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Dónde las retirás</h2>
        <p class="lead">Traé tu DNI y el número de pedido.</p>
      </div>
      <div class="env-places">
        <article class="env-place reveal">
          <span class="tile-icon"><?= icon('storefront') ?></span>
          <h3>Nuestra sucursal</h3>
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
        <h2 class="h-section">Cuándo están listas</h2>
        <p class="lead">Es el tiempo normal de impresión, una vez abonado el pedido.<?= $zones ? ' Si elegís envío, se suma lo que tarde en llegar.' : '' ?></p>
      </div>
      <ol class="env-times reveal d1">
        <?php foreach ($readyTimes as [$time, $detail]): ?>
          <li><b><?= e($time) ?></b><span><?= e($detail) ?></span></li>
        <?php endforeach ?>
      </ol>
    </div>
  </section>
  <?php endif ?>

  <section class="section env-help" id="devoluciones">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Si algo no salió bien</h2>
        <p class="lead"><?= e(setting('claims_lead')) ?></p>
      </div>
      <ol class="env-steps reveal d1">
        <?php foreach (array_filter(array_map('trim', explode("\n", (string) setting('claims_steps')))) as $step): ?><li><?= e($step) ?></li><?php endforeach ?>
      </ol>
    </div>
  </section>
</main>
