<?php
$categories = array_filter(app(App\Repositories\CategoryRepository::class)->all(), static fn ($c) => $c['product_count'] > 0);
$address = app(App\Services\Settings::class)->fullAddress();
?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand" href="<?= url('/') ?>"><?= $this->partial('partials/brand') ?></a>
      <p><?= e(setting('tagline')) ?></p>
    </div>
    <div>
      <h3>Local</h3>
      <p>
        <a class="f-link" href="<?= e(setting('maps_url')) ?>" target="_blank" rel="noopener"><i class="i-pin" aria-hidden="true"></i><span><?= e($address) ?></span></a><br>
        <?= e(setting('hours')) ?><br>
        <a href="<?= url('/envios#retiro') ?>"><?= has_shipping() ? 'Envíos y retiro' : 'Retiro en sucursal' ?></a>
      </p>
    </div>
    <div>
      <h3><a href="<?= url('/contacto') ?>">Contacto</a></h3>
      <p>
        <?php if (whatsapp_url()): ?><a class="f-link" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i><span>WhatsApp</span></a><br><?php endif ?>
        <?php if (setting('phone')): ?><a class="f-link" href="tel:<?= e(digits((string) setting('phone'))) ?>"><i class="i-tel" aria-hidden="true"></i><span><?= e(setting('phone')) ?></span></a><br><?php endif ?>
        <?php if (setting('instagram')): ?><a class="f-link" href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener"><i class="i-ig" aria-hidden="true"></i><span>Instagram</span></a><?php endif ?>
      </p>
    </div>
    <div>
      <h3>Productos</h3>
      <p><?= implode('<br>', array_map(static fn ($c) => '<a href="' . url("/categoria/{$c['slug']}") . '">' . e($c['name']) . '</a>', $categories)) ?></p>
    </div>
  </div>
  <div class="container footer-base">
    <span>© <?= date('Y') ?> <?= e(setting('name')) ?></span>
    <?php if (setting('legal_name')): ?><span><?= e(setting('legal_name')) ?></span><?php endif ?>
    <span>Desarrollado por <a href="https://australsolutions.com.ar" target="_blank" rel="noopener">Austral Solutions</a></span>
  </div>
</footer>
