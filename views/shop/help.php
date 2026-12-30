<?php
/** @var array $faqs */
$topics = App\Repositories\ContentRepository::TOPICS;
$usedTopics = array_intersect_key($topics, array_flip(array_column($faqs, 'topic')));
$email = (string) setting('email');
$phone = (string) setting('phone');
?>
<main>
  <section class="container help-hero">
    <div class="help-hero-copy">
      <?= $this->partial('partials/crumbs', ['items' => [['Ayuda', null]]]) ?>
      <h1>¿En qué te ayudamos?</h1>
      <p class="lead">Cómo pedir, cómo mandarnos tus fotos, pagos, retiro y calidad de impresión.</p>
      <form class="help-search" role="search" id="help-search">
        <label for="help-q" class="sr-only">Buscar en las preguntas frecuentes</label>
        <?= icon('magnifying-glass') ?>
        <input class="input" id="help-q" type="search" placeholder="Papel, cupón, tamaño..." autocomplete="off">
      </form>
    </div>
    <aside class="help-contact" aria-labelledby="help-contact-title">
      <h2 id="help-contact-title">Hablá con nosotros</h2>
      <p>Atendemos de <?= e(lc_first((string) setting('hours'))) ?>, en <?= e(app(App\Services\Settings::class)->fullAddress()) ?>.</p>
      <?php if (whatsapp_url()): ?><a class="btn btn-wa" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>WhatsApp</a><?php endif ?>
      <ul class="help-contact-list">
        <?php if ($phone): ?><li><a href="tel:<?= e(digits($phone)) ?>"><i class="i-tel" aria-hidden="true"></i><span><?= e($phone) ?></span></a></li><?php endif ?>
        <?php if ($email): ?><li><a href="mailto:<?= e($email) ?>"><?= icon('envelope-simple') ?><span><?= e($email) ?></span></a></li><?php endif ?>
      </ul>
    </aside>
  </section>

  <section class="section help-steps-sec" id="como-pedir">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Cómo hacer un pedido</h2>
        <p class="lead">Desde el navegador del celular o de la compu, a cualquier hora.</p>
      </div>
      <ol class="help-steps reveal d1">
        <li><?= icon('frame-corners') ?><strong>Elegí el tamaño</strong><span>10×15, 13×18, 15×21, ampliaciones grandes y más.</span></li>
        <li><?= icon('upload-simple') ?><strong>Subí tus fotos</strong><span>Arrastralas o elegilas de la galería. Podés cargar muchas a la vez.</span></li>
        <li><?= icon('sliders-horizontal') ?><strong>Elegí papel y borde</strong><span>Brillo o lustre, con borde blanco o sin borde.</span></li>
        <li><?= icon('storefront') ?><strong>Pagalo y retiralo</strong><span>Lo imprimimos una vez abonado y te avisamos cuando está listo en la sucursal.</span></li>
      </ol>
    </div>
  </section>


  <?php if (whatsapp_url()): ?>
  <section class="section help-send" id="otras-formas">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Otras formas de mandarnos tus fotos</h2>
        <p class="lead">Si no podés subirlas desde la web, usá alguno de estos medios.</p>
      </div>
      <div class="send-grid">
        <article class="send-wa reveal" aria-labelledby="wa-title">
          <div class="send-wa-head">
            <span class="send-icon"><i class="i-wa" aria-hidden="true"></i></span>
            <div>
              <h3 id="wa-title">Por WhatsApp, en calidad HD</h3>
              <p>Con la opción HD tu foto llega con mucha más resolución y se puede imprimir más grande.</p>
            </div>
          </div>
        <div class="send-os" role="radiogroup" aria-label="Tu celular">
          <label><input type="radio" name="os" value="iphone" checked>iPhone</label>
          <label><input type="radio" name="os" value="android">Android</label>
        </div>
        <ol class="wa-steps" data-os="iphone">
          <li>Abrí el chat y tocá el botón <b>+</b>.</li>
          <li>Tocá <b>Fotos</b>.</li>
          <li>Elegí las fotos y tocá <b>Listo</b>.</li>
          <li>Tocá el botón <b>HD</b> de arriba.</li>
          <li>Elegí <b>Calidad HD</b> y tocá <b>Listo</b>.</li>
          <li>Tocá la flecha verde para enviar.</li>
        </ol>
        <ol class="wa-steps" data-os="android" hidden>
          <li>Abrí el chat y tocá el clip.</li>
          <li>Tocá <b>Galería</b>.</li>
          <li>Elegí las fotos y tocá el botón verde.</li>
          <li>Tocá el botón <b>HD</b> de arriba.</li>
          <li>Elegí <b>Calidad HD</b> y tocá <b>Listo</b>.</li>
          <li>Tocá la flecha verde para enviar.</li>
        </ol>
        <p class="send-note"><?= icon('info') ?>Si el botón HD aparece gris, la foto ya es chica y sirve hasta 13×18. Para la máxima calidad, mandala como Documento.</p>
          <a class="btn btn-wa" href="<?= e(whatsapp_url('Hola, les mando fotos para imprimir.')) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>WhatsApp</a>
        </article>
        <?php foreach ([
            ['paper-plane-tilt', 'WeTransfer', 'Subilas en wetransfer.com y mandanos el enlace.'],
            ['google-drive-logo', 'Google Drive o Fotos', 'Compartí la carpeta o el álbum con un enlace.'],
            ['apple-logo', 'iCloud', 'En el iPhone, seleccioná las fotos, tocá Compartir y elegí Enlace de iCloud.'],
        ] as $i => [$iconName, $name, $text]): ?>
          <article class="send-card reveal d1">
            <span class="send-icon"><?= icon($iconName) ?></span>
            <h3><?= $name ?></h3>
            <p><?= $text ?></p>
            <a class="tile-link" href="<?= e(whatsapp_url("Hola, les mando el enlace de $name con mis fotos: ")) ?>" target="_blank" rel="noopener">Mandar el enlace<?= icon('arrow-up-right') ?></a>
          </article>
        <?php endforeach ?>
      </div>
    </div>
  </section>
  <?php endif ?>

  <section class="section" id="resolucion">
    <div class="container res-grid">
      <div class="res-main reveal">
        <h2 class="h-section">¿Hasta qué tamaño podés imprimir?</h2>
        <p class="lead">Depende de la resolución de la foto: cuantos más megapíxeles tenga, más grande sale sin verse pixelada.</p>
        <div class="res-table-wrap">
          <table class="res-table">
            <thead><tr><th scope="col">Foto</th><th scope="col">Excelente hasta</th><th scope="col">Muy buena hasta</th></tr></thead>
            <tbody>
              <tr class="res-group"><th colspan="3" scope="colgroup">Fotos que te mandaron o bajaste</th></tr>
              <tr><th scope="row">Instagram<small>Cerca de 1,5 MP</small></th><td data-l="Excelente">10×15</td><td data-l="Muy buena">13×18</td></tr>
              <tr><th scope="row">WhatsApp común<small>Cerca de 2 MP</small></th><td data-l="Excelente">10×15</td><td data-l="Muy buena">13×18</td></tr>
              <tr><th scope="row">Facebook, subida en HD<small>Cerca de 3 MP</small></th><td data-l="Excelente">13×18</td><td data-l="Muy buena">15×21</td></tr>
              <tr><th scope="row">WhatsApp HD<small>Cerca de 12 MP</small></th><td data-l="Excelente">30×40</td><td data-l="Muy buena">40×60</td></tr>
              <tr class="res-group"><th colspan="3" scope="colgroup">Fotos sacadas con tu celular</th></tr>
              <tr><th scope="row">Selfie de 8 a 10 MP<small>Moto G85, Pixel 9</small></th><td data-l="Excelente">20×30</td><td data-l="Muy buena">30×40</td></tr>
              <tr><th scope="row">Cámara o selfie de 12 MP<small>Galaxy A56 y S25, Moto G85, Pixel 9, selfie de iPhone 16</small></th><td data-l="Excelente">30×40</td><td data-l="Muy buena">40×60</td></tr>
              <tr><th scope="row">Cámara de 24 MP o más<small>iPhone 16 y 16 Pro</small></th><td data-l="Excelente" colspan="2" class="res-span">40×60</td></tr>
            </tbody>
          </table>
        </div>
        <p class="res-foot">Valores aproximados. Pueden variar según el modelo, la configuración y el formato de la foto.</p>
      </div>
      <aside class="res-aside reveal d1">
        <div class="res-box note taped">
          <h3 class="hand">Cómo ver la resolución</h3>
          <dl>
            <dt>iPhone</dt><dd>En Fotos, deslizá la foto hacia arriba o tocá <i class="ph ph-info" aria-label="el ícono de información"></i>.</dd>
            <dt>Android</dt><dd>En Galería o Google Fotos, deslizá hacia arriba o tocá Detalles.</dd>
            <dt>Compu</dt><dd>Clic derecho en la foto: Propiedades y Detalles en Windows, Obtener información en Mac.</dd>
          </dl>
        </div>
        <ul class="check-list res-tips">
          <li><?= icon('check') ?><span>Usá la foto original del celular, no una reenviada.</span></li>
          <li><?= icon('check') ?><span>Recortar o hacer zoom le quita píxeles a la foto.</span></li>
          <li><?= icon('check') ?><span>Una captura de pantalla tiene entre 2 y 3 MP: sirve para 10×15.</span></li>
        </ul>
      </aside>
    </div>
  </section>


  <?php if ($faqs): ?>
  <section class="section help-faq-sec" id="preguntas">
    <div class="container help-faq">
      <div class="help-faq-head reveal">
        <h2 class="h-section">Preguntas frecuentes</h2>
        <div class="help-topics" role="group" aria-label="Filtrar por tema">
          <button type="button" class="topic is-on" data-topic="" aria-pressed="true">Todas</button>
          <?php foreach ($usedTopics as $id => $label): ?><button type="button" class="topic" data-topic="<?= $id ?>" aria-pressed="false"><?= $label ?></button><?php endforeach ?>
        </div>
        <p class="help-count" id="help-count" aria-live="polite"></p>
      </div>
      <div class="faq-list reveal d1" id="help-list">
        <?php foreach ($faqs as $faq): ?><?= $this->partial('partials/faq-item', ['faq' => $faq]) ?><?php endforeach ?>
      </div>
      <div class="help-empty" id="help-empty" hidden>
        <?= icon('chat-circle-text') ?>
        <strong>No encontramos preguntas con “<span id="help-empty-q"></span>”</strong>
        <p>Probá con otra palabra o escribinos y te respondemos.</p>
        <div class="help-empty-actions"><button type="button" class="btn btn-ghost btn-sm" id="help-clear">Ver todas</button></div>
      </div>
    </div>
  </section>
  <?php endif ?>
</main>
