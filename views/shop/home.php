<?php
/** @var array $featured @var bool $hasPrints @var array $tiers @var int $maxPercent @var array $zones @var array $faqs @var bool $hasReviews */
$address = app(App\Services\Settings::class)->fullAddress();
$hours = 'de ' . lc_first((string) setting('hours'));
$heroTitle = preg_replace('/\*([^*]+)\*/', '<span class="marker">$1</span>', e(setting('home_title')));
$bestPrice = static fn (array $p): int => (int) round($p['price'] * (1 - ($p['has_volume_discount'] ? $maxPercent : 0) / 100));
$samples = ['arbol-viento', 'flores', 'atardecer'];
$firstTier = $tiers[0] ?? null;
$payments = app(App\Services\PaymentMethods::class)->available();
?>
<main>
  <section class="hero">
    <div class="container hero-grid">
      <div class="hero-copy">
        <h1 class="h-display"><?= $heroTitle ?></h1>
        <p class="lead"><?= e(setting('home_lead')) ?></p>
        <div class="hero-ctas">
          <a class="btn btn-primary" href="<?= url('/revelar') ?>"><?= icon('upload-simple') ?>Subir fotos</a>
          <a class="btn btn-ghost" href="#precios">Ver precios</a>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <?php foreach ([['home_image_2', 'hp-2'], ['home_image_1', 'hp-1'], ['home_image_3', 'polaroid taped hp-3']] as [$key, $class]): ?>
          <?php if (setting($key)): ?><div class="print <?= $class ?>"><img src="<?= asset((string) setting($key)) ?>" alt=""></div><?php endif ?>
        <?php endforeach ?>
      </div>
    </div>
  </section>

  <section class="trust" aria-label="Por qué elegirnos">
    <div class="container trust-row">
      <?php if (setting('trust_title')): ?>
        <div class="trust-item"><?= icon('shield-check') ?><div><strong><?= e(setting('trust_title')) ?></strong><span><?= e(setting('trust_text')) ?></span></div></div>
      <?php endif ?>
      <?php if ($maxPercent): ?>
        <div class="trust-item"><?= icon('tag') ?><div><strong>Hasta <?= $maxPercent ?>% menos</strong><span>Copiando <?= (int) $firstTier['min_qty'] ?> fotos o más de un mismo tamaño</span></div></div>
      <?php endif ?>
      <?php if (setting('trust2_title')): ?>
        <div class="trust-item"><?= icon('identification-card') ?><div><strong><?= e(setting('trust2_title')) ?></strong><span><?= e(setting('trust2_text')) ?></span></div></div>
      <?php endif ?>
      <div class="trust-item"><?= icon('storefront') ?><div><strong>Retiro en sucursal</strong><span><?= e($address) ?></span></div></div>
    </div>
  </section>

  <?php if ($featured): ?>
  <section class="section">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Los tamaños que más se piden</h2>
        <?php if ($maxPercent): ?><p class="lead">Desde <?= (int) $firstTier['min_qty'] ?> copias del mismo tamaño y papel pagás <?= (int) $firstTier['percent'] ?>% menos.</p><?php endif ?>
      </div>
      <div class="featured">
        <?php foreach ($featured as $i => $p): ?>
          <a class="feat-card <?= $i === 0 ? 'is-main' : '' ?> reveal d<?= $i ?>" href="<?= url($p['path']) ?>">
            <div class="feat-stage">
              <?php $ratio = "{$p['width_cm']}/{$p['height_cm']}" ?>
              <div class="print" style="width:<?= $i === 0 ? 'min(46%,230px)' : '126px' ?>;aspect-ratio:<?= $ratio ?>"><img src="<?= asset("assets/img/fotos/{$samples[$i]}.jpg") ?>" alt="Ejemplo de copia <?= e($p['name']) ?>" loading="lazy" style="aspect-ratio:<?= $ratio ?>"></div>
            </div>
            <div class="feat-meta">
              <div>
                <?php if ($i === 0): ?><span class="badge badge-ink">El más pedido</span><?php endif ?>
                <h3><?= e($p['title']) ?></h3>
                <p>Papel <?= $p['is_lustre_only'] ? 'lustre' : 'brillo o lustre' ?></p>
              </div>
              <div>
                <div class="price"><?= money((int) $p['price']) ?> <small>c/u</small></div>
                <?php if ($bestPrice($p) < $p['price']): ?><div class="price-from">desde <?= money($bestPrice($p)) ?> por cantidad</div><?php endif ?>
              </div>
            </div>
          </a>
        <?php endforeach ?>
      </div>
    </div>
  </section>
  <?php endif ?>

  <?php if ($hasPrints): ?>
  <section class="section section-flush" id="precios">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Todos los tamaños y precios</h2>
        <p class="lead">Tocá un tamaño para verlo a escala junto a una copia 10×15.</p>
      </div>
      <div class="sizer reveal">
        <div class="size-list" role="group" aria-label="Tamaños" id="size-list"></div>
        <div class="size-stage" id="size-stage">
          <div class="size-ref" id="size-ref"><span class="size-cap">10×15</span></div>
          <div class="size-print" id="size-print"><img src="<?= asset('assets/img/fotos/lago-escondido.jpg') ?>" alt="" loading="lazy"><span class="size-cap" id="size-print-cap"></span></div>
        </div>
        <div class="size-info" id="size-info" aria-live="polite"></div>
      </div>
    </div>
  </section>
  <?php endif ?>

  <section class="section section-surface">
    <div class="container how">
      <div class="how-head section-head reveal">
        <h2 class="h-section">Pedir tus copias lleva un par de minutos</h2>
        <p class="lead">Sin instalar nada. Desde el navegador del celular alcanza.</p>
        <div><a class="btn btn-primary" href="<?= url('/revelar') ?>">Subir fotos</a></div>
      </div>
      <ol class="how-steps">
        <?php foreach ([
            ['images', 'Subí tus fotos', 'Elegilas de la galería del celular o de la compu. Podés subir muchas juntas.'],
            ['sliders-horizontal', 'Elegí tamaño, papel y borde', 'Brillo o lustre, con o sin borde blanco. Ves el precio final antes de pagar.'],
            $zones
                ? ['package', 'Retiralas o recibilas', 'En nuestra sucursal, o con envío a ' . e(implode(' y ', array_column($zones, 'name'))) . '.']
                : ['storefront', 'Retiralas en sucursal', 'Te avisamos cuando estén listas.'],
        ] as $i => [$iconName, $heading, $text]): ?>
          <li class="how-step reveal d<?= $i ?>">
            <span class="how-icon"><?= icon($iconName) ?></span>
            <div><h3><?= $heading ?></h3><p><?= $text ?></p></div>
          </li>
        <?php endforeach ?>
      </ol>
    </div>
  </section>

  <?php if (setting('quality_image')): ?>
  <section class="section">
    <div class="container quality">
      <div class="reveal">
        <div class="ba" id="ba">
          <img src="<?= asset((string) setting('quality_image')) ?>" alt="La misma foto después del ajuste de color" loading="lazy">
          <img class="ba-before" src="<?= asset((string) setting('quality_image')) ?>" alt="" loading="lazy">
          <span class="ba-line"></span>
          <span class="ba-knob" style="left:var(--pos)"><?= icon('arrows-horizontal') ?></span>
          <input type="range" min="0" max="100" value="50" aria-label="Comparar foto original y foto ajustada">
        </div>
        <div class="ba-legend"><span><?= icon('arrow-bend-left-up') ?>Como la sacaste</span><span>Como te llega<?= icon('arrow-bend-right-up') ?></span></div>
      </div>
      <div class="quality-copy reveal d1">
        <h2 class="h-section"><?= e(setting('quality_title')) ?></h2>
        <p class="lead"><?= e(setting('quality_lead')) ?></p>
        <ul class="check-list">
          <?php foreach (array_filter(array_map('trim', explode("\n", (string) setting('quality_points')))) as $point): ?>
            <li><?= icon('check-circle') ?><span><?= e($point) ?></span></li>
          <?php endforeach ?>
        </ul>
      </div>
    </div>
  </section>
  <?php endif ?>

  <section class="section section-flush" id="envios">
    <div class="container">
      <div class="section-head reveal"><h2 class="h-section"><?= $zones ? 'Descuentos, envíos y formas de pago' : 'Descuentos y formas de pago' ?></h2></div>
      <div class="bento">
        <?php if ($tiers): ?>
        <div class="tile tile-disc reveal">
          <div>
            <h3>Más copias, menos precio por foto</h3>
            <p>Para fotos del mismo tamaño y papel. Se aplica solo en el carrito.</p>
          </div>
          <div class="disc-tiers">
            <?php foreach ($tiers as $t): ?><div><b><?= (int) $t['percent'] ?>%</b><span>desde <?= (int) $t['min_qty'] ?> fotos</span></div><?php endforeach ?>
          </div>
        </div>
        <?php endif ?>
        <?php if (setting('urgent_enabled')): ?>
        <div class="tile tile-urgent reveal d1">
          <?= icon('lightning') ?>
          <div class="big"><?= e(setting('urgent_time')) ?></div>
          <div><h3>Retiro urgente</h3><p>Pasás a buscarlo por la sucursal, por <mark class="hl"><?= money((int) setting('urgent_price')) ?> extra</mark>.</p></div>
        </div>
        <?php else: ?>
        <div class="tile tile-urgent tile-ready reveal d1">
          <?= icon('bell-ringing') ?>
          <h3 class="big">Te avisamos cuando estén listas</h3>
          <?php if (setting('ready_text')): ?><p><?= e(setting('ready_text')) ?>.</p><?php endif ?>
        </div>
        <?php endif ?>
        <?php if ($zones): ?>
        <div class="tile reveal">
          <span class="tile-icon"><?= icon('truck') ?></span>
          <h3>Envíos</h3>
          <ul class="ship-list">
            <?php foreach (array_slice($zones, 0, 4) as $z): ?><li><span><?= e($z['name']) ?></span><b><?= money((int) $z['price']) ?></b></li><?php endforeach ?>
          </ul>
        </div>
        <?php endif ?>
        <div class="tile tile-pickup reveal d1">
          <span class="tile-icon"><?= icon('storefront') ?></span>
          <h3>Retiro en sucursal</h3>
          <p>En <?= e($address) ?>, <?= e($hours) ?>.</p>
          <a class="tile-link" href="<?= url('/envios') ?>"><?= $zones ? 'Envíos y retiro' : 'Cómo retirar' ?><?= icon('arrow-right') ?></a>
        </div>
        <div class="tile reveal d2">
          <span class="tile-icon"><?= icon('wallet') ?></span>
          <h3>Pagá como quieras</h3>
          <div class="pay-list"><?php foreach ($payments as $payment): ?><span class="badge"><?= e($payment['name']) ?></span><?php endforeach ?></div>
          <p>Una vez abonadas, imprimimos tus fotos. En la sucursal podés pagar en efectivo o con tarjeta de crédito o débito.</p>
          <?php if (setting('min_order')): ?><p>La compra mínima es de <?= money((int) setting('min_order')) ?> en productos.</p><?php endif ?>
        </div>
      </div>
    </div>
  </section>

  <?php if ($hasReviews): ?>
  <section class="section section-surface" id="reviews" hidden>
    <div class="container">
      <div class="reviews-head">
        <div>
          <h2 class="h-section">Lo que dicen <span class="marker">los clientes</span></h2>
          <p class="reviews-score" id="reviews-score"></p>
        </div>
        <div class="track-ctrls">
          <button class="icon-btn" type="button" data-track="-1" aria-label="Reseñas anteriores"><?= icon('arrow-left') ?></button>
          <button class="icon-btn" type="button" data-track="1" aria-label="Más reseñas"><?= icon('arrow-right') ?></button>
        </div>
      </div>
      <div class="reviews-track" id="reviews-track"></div>
      <p class="muted reviews-note">Reseñas de Google Maps, sin filtrar y en el orden de relevancia que define Google.</p>
    </div>
  </section>
  <?php endif ?>

  <?php if ($faqs): ?>
  <section class="section" id="ayuda">
    <div class="container faq">
      <div class="faq-aside reveal">
        <h2 class="h-section">Preguntas frecuentes</h2>
        <a class="tile-link" href="<?= url('/ayuda') ?>">Toda la ayuda<?= icon('arrow-right') ?></a>
        <?php if (whatsapp_url()): ?>
        <div class="contact-card note taped">
          <strong class="hand">¿No encontrás lo que buscás?</strong>
          <p class="muted">Escribinos por WhatsApp, <?= e($hours) ?>.</p>
          <div><a class="btn btn-wa btn-sm" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>WhatsApp</a></div>
        </div>
        <?php endif ?>
      </div>
      <div class="faq-list reveal d1">
        <?php foreach ($faqs as $i => $faq): ?><?= $this->partial('partials/faq-item', ['faq' => $faq, 'open' => $i === 0]) ?><?php endforeach ?>
      </div>
    </div>
  </section>
  <?php endif ?>
</main>
