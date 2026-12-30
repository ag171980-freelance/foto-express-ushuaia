<?php
/** @var ?array $customer */
$address = app(App\Services\Settings::class)->fullAddress();
$hours = lc_first((string) setting('hours'));
$phone = (string) setting('phone');
$email = (string) setting('email');
$social = array_filter(['instagram' => (string) setting('instagram'), 'facebook' => (string) setting('facebook')]);
$field = fn (string $name, string $label, string $attrs, array $extra = []): string
    => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'attrs' => $attrs] + $extra);
?>
<main>
  <section class="container ct-hero">
    <div class="ct-hero-copy">
      <?= $this->partial('partials/crumbs', ['items' => [['Contacto', null]]]) ?>
      <h1>Contacto</h1>
      <p class="lead">Escribinos, llamanos o dejanos tu consulta. Atendemos de <?= e($hours) ?>.</p>
    </div>
    <div class="ch-grid">
      <?php if (whatsapp_url()): ?>
      <article class="ch ch-wa">
        <span class="ch-icon"><i class="i-wa" aria-hidden="true"></i></span>
        <h2>WhatsApp</h2>
        <p>Para consultas y para mandarnos tus fotos en calidad HD.</p>
        <a class="btn btn-wa" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>Escribir por WhatsApp</a>
      </article>
      <?php endif ?>
      <?php if ($phone): ?>
      <article class="ch">
        <span class="ch-icon"><i class="i-tel" aria-hidden="true"></i></span>
        <h2>Teléfono</h2>
        <p class="ch-value"><?= e($phone) ?></p>
        <p>Atendemos de <?= e($hours) ?>.</p>
        <a class="tile-link" href="tel:<?= e(digits($phone)) ?>">Llamar<?= icon('arrow-right') ?></a>
      </article>
      <?php endif ?>
      <?php if ($email): ?>
      <article class="ch">
        <span class="ch-icon"><?= icon('envelope-simple') ?></span>
        <h2>Mail</h2>
        <p class="ch-value ch-mail"><?= e($email) ?></p>
        <a class="tile-link" href="mailto:<?= e($email) ?>">Mandar un mail<?= icon('arrow-right') ?></a>
      </article>
      <?php endif ?>
      <?php if ($social): ?>
      <article class="ch ch-social">
        <div class="ch-social-head"><h2>Seguinos</h2></div>
        <ul class="ch-social-list">
          <?php foreach ($social as $network => $link): ?>
            <li><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= icon("$network-logo") ?><?= ucfirst($network) ?></a></li>
          <?php endforeach ?>
        </ul>
      </article>
      <?php endif ?>
    </div>
  </section>

  <section class="section ct-form-sec" id="consulta">
    <div class="container ct-form-grid">
      <div class="ct-form-main reveal">
        <h2 class="h-section">Dejanos tu consulta</h2>
        <p class="lead">Completá tus datos y te respondemos por mail.</p>
        <form class="ct-form" id="ct-form" novalidate>
          <div class="form-grid two">
            <?= $field('name', 'Nombre', 'autocomplete="name" maxlength="120" required', ['value' => $customer ? "{$customer['first_name']} {$customer['last_name']}" : '']) ?>
            <?= $field('email', 'Mail', 'autocomplete="email" maxlength="190" required', ['type' => 'email', 'value' => $customer['email'] ?? '']) ?>
            <?= $field('phone', 'Teléfono', 'autocomplete="tel" inputmode="tel" maxlength="40"', ['type' => 'tel', 'optional' => true, 'value' => $customer['phone'] ?? '']) ?>
            <div class="field">
              <label for="f-reason">Motivo</label>
              <select class="select" id="f-reason" name="reason" required>
                <option value="">Elegí una opción</option>
                <?php foreach (App\Repositories\ContentRepository::REASONS as $key => $label): ?>
                  <option value="<?= $key ?>"<?= in_array($key, ['estado', 'problema'], true) ? ' data-order' : '' ?>><?= $label ?></option>
                <?php endforeach ?>
              </select>
              <span class="field-error" hidden></span>
            </div>
            <div class="span-2" id="ct-order-field" hidden>
              <?= $field('order_number', 'Número de pedido', 'autocomplete="off" maxlength="20" placeholder="FE-1001"', ['help' => 'Está en la confirmación de tu compra.']) ?>
            </div>
            <div class="field span-2">
              <label for="f-body">Mensaje</label>
              <textarea class="input ct-msg" id="f-body" name="body" rows="5" maxlength="5000" required></textarea>
              <span class="field-error" hidden></span>
            </div>
          </div>
          <div class="ct-actions">
            <button class="btn btn-primary" type="submit"><?= icon('paper-plane-tilt') ?>Enviar consulta</button>
            <?php if (whatsapp_url()): ?><button class="link-btn" type="button" id="ct-wa"><i class="i-wa" aria-hidden="true"></i>Mandarlo por WhatsApp</button><?php endif ?>
          </div>
        </form>
        <div class="ct-done" id="ct-done" hidden tabindex="-1">
          <span class="ct-done-icon"><?= icon('check') ?></span>
          <h3>Recibimos tu consulta</h3>
          <p>Te respondemos a <b id="ct-done-mail"></b>.</p>
          <button class="btn btn-ghost btn-sm" type="button" id="ct-again">Enviar otra consulta</button>
        </div>
      </div>
      <aside class="ct-aside note taped reveal d1" aria-labelledby="ct-aside-title">
        <h3 class="hand" id="ct-aside-title">Quizás ya está respondido</h3>
        <ul class="ct-links">
          <?php foreach ([['/ayuda#como-pedir', 'Cómo hacer un pedido'], ['/ayuda#resolucion', 'Hasta qué tamaño podés imprimir'], ['/envios#tiempos', 'Cuándo están listas'], ['/envios#devoluciones', 'Si algo no salió bien']] as [$path, $label]): ?>
            <li><a href="<?= url($path) ?>"><span><?= $label ?></span><?= icon('arrow-right') ?></a></li>
          <?php endforeach ?>
        </ul>
        <a class="tile-link" href="<?= url('/ayuda#preguntas') ?>">Todas las preguntas frecuentes<?= icon('arrow-right') ?></a>
      </aside>
    </div>
  </section>

  <section class="section" id="local">
    <div class="container">
      <div class="section-head reveal">
        <h2 class="h-section">Dónde estamos</h2>
        <p class="lead">Pasá a dejar o a retirar tus fotos.</p>
      </div>
      <div class="ct-places">
        <article class="ct-place reveal">
          <div class="ct-map"><iframe title="Mapa de <?= e($address) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=<?= rawurlencode("$address") ?>&amp;z=16&amp;output=embed"></iframe></div>
          <div class="ct-place-body">
            <h3>Nuestro local</h3>
            <p class="ep-address"><?= e($address) ?></p>
            <p class="ep-hours"><?= icon('clock') ?><?= e(setting('hours')) ?></p>
            <a class="btn btn-ghost btn-sm" href="<?= e(setting('maps_url')) ?>" target="_blank" rel="noopener"><i class="i-pin" aria-hidden="true"></i>Cómo llegar</a>
          </div>
        </article>
      </div>
    </div>
  </section>
</main>
