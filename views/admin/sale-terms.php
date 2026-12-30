<?php
/** @var array $values @var array $errors @var bool $storeOpen @var bool $urgent @var int $minOrder */
$switch = static fn (string $section, string $label, bool $on): string =>
    '<form class="pay-switch" method="post" action="' . url("/admin/condiciones/$section/activo") . '">' . csrf_field()
    . '<input type="hidden" name="activo" value="' . ($on ? '0' : '1') . '">'
    . '<button class="switch" type="submit" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . e($label) . '"></button></form>';
$field = fn (string $key, string $label, string $help = '', bool $number = false): string => $this->partial('partials/field', [
    'name' => $key, 'label' => $label, 'help' => $help, 'error' => $errors[$key] ?? '',
    'value' => $values[$key] === -1 ? '' : $values[$key], 'attrs' => $number ? 'inputmode="numeric"' : '',
]);
// Si hubo un error, su sección queda abierta.
$open = match (true) {
    isset($errors['closed_title']) => 'pedidos',
    isset($errors['min_order']) => 'minima',
    (bool) $errors => 'urgente',
    default => '',
};
$title = static fn (string $id, string $text): string => "<h2 id=\"t-$id\"><button class=\"pay-open\" type=\"button\" aria-expanded=\"" . ($open === $id ? 'true' : 'false')
    . "\" aria-controls=\"term-$id\">$text" . icon('caret-down') . '</button></h2>';
?>
<div class="admin-head"><h1>Condiciones de venta</h1></div>

<div class="admin-terms">
<section class="panel term" data-method="pedidos" aria-labelledby="t-pedidos">
  <div class="term-head">
    <div>
      <?= $title('pedidos', 'Recibir pedidos') ?>
      <p class="pay-state<?= $storeOpen ? '' : ' is-danger' ?>" aria-live="polite"><?= $storeOpen ? 'La web recibe pedidos.' : 'En pausa: nadie puede comprar y la web muestra el aviso.' ?></p>
    </div>
    <?= $switch('pedidos', 'Recibir pedidos', $storeOpen) ?>
  </div>
  <div class="method-detail<?= $open === 'pedidos' ? ' is-open' : '' ?>" id="term-pedidos"<?= $open === 'pedidos' ? '' : ' hidden' ?>>
    <div><form class="admin-form" method="post" action="<?= url('/admin/condiciones/pedidos') ?>">
    <?= csrf_field() ?>
    <div><h3>Aviso para los clientes</h3><p class="muted">Se abre como ventana al entrar a la web, solo mientras los pedidos están en pausa.</p></div>
    <?= $field('closed_title', 'Título') ?>
    <div class="field">
      <label for="f-closed_text">Mensaje</label>
      <textarea class="input" id="f-closed_text" name="closed_text" rows="3"><?= e($values['closed_text']) ?></textarea>
      <span class="field-help">Conviene decir cuándo vuelven. Por ejemplo: Volvemos el lunes 20 de enero.</span>
    </div>
    <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar aviso</button></div>
  </form></div>
  </div>
</section>

<section class="panel term" aria-labelledby="t-minima">
  <div class="term-head">
    <div>
      <?= $title('minima', 'Compra mínima') ?>
      <p class="pay-state"><?= $minOrder ? 'Si los productos suman menos de ' . money($minOrder) . ', se cobra ese mínimo.' : 'Sin mínimo.' ?></p>
    </div>
  </div>
  <div class="method-detail<?= $open === 'minima' ? ' is-open' : '' ?>" id="term-minima"<?= $open === 'minima' ? '' : ' hidden' ?>>
    <div><form class="admin-form" method="post" action="<?= url('/admin/condiciones/minima') ?>">
    <?= csrf_field() ?>
    <?= $field('min_order', 'Mínimo en productos ($)', 'No cuenta el envío ni el recargo por urgente. 0 = sin mínimo.', true) ?>
    <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar mínimo</button></div>
  </form></div>
  </div>
</section>

<section class="panel term" data-method="urgente" aria-labelledby="t-urgente">
  <div class="term-head">
    <div>
      <?= $title('urgente', 'Retiro urgente') ?>
      <p class="pay-state" aria-live="polite"><?= $urgent ? 'Se ofrece a quienes retiran en el local.' : 'No se ofrece.' ?></p>
    </div>
    <?= $switch('urgente', 'Ofrecer retiro urgente', $urgent) ?>
  </div>
  <div class="method-detail<?= $open === 'urgente' ? ' is-open' : '' ?>" id="term-urgente"<?= $open === 'urgente' ? '' : ' hidden' ?>>
    <div><form class="admin-form" method="post" action="<?= url('/admin/condiciones/urgente') ?>">
    <?= csrf_field() ?>
    <div class="form-grid two">
      <?= $field('urgent_price', 'Recargo ($)', 'Se cobra una vez por pedido.', true) ?>
      <?= $field('urgent_time', 'Listo en', 'Por ejemplo: 3 hs.') ?>
    </div>
    <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar urgente</button></div>
  </form></div>
  </div>
</section>
</div>
