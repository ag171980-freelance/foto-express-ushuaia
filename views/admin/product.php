<?php
/** @var array $product @var array $categories @var array $errors */
$isPrint = $product['kind'] === 'print';
$error = static fn (string $key): string => isset($errors[$key]) ? '<span class="field-error">' . e($errors[$key]) . '</span>' : '';
$input = fn (string $name, string $label, string $attrs = '', string $help = ''): string => $this->partial('partials/field', [
    'name' => $name, 'label' => $label, 'attrs' => $attrs, 'help' => $help, 'error' => $errors[$name] ?? '',
    'value' => is_float($product[$name]) ? rtrim(rtrim(number_format($product[$name], 1, ',', ''), '0'), ',') : ($name === 'price' && $product[$name] === -1 ? '' : $product[$name]),
]);
$check = static fn (string $name, string $label): string => '<label class="check"><input type="checkbox" name="' . $name . '"' . ($product[$name] ? ' checked' : '') . '>' . $label . '</label>';
$options = [...$product['options'], ['label' => '', 'price' => null], ['label' => '', 'price' => null]];
?>
<a class="admin-back" href="<?= url('/admin/productos' . (isset($product['category_slug']) ? "?categoria={$product['category_slug']}" : '')) ?>"><?= icon('arrow-left') ?>Productos</a>
<div class="admin-head">
  <h1><?= $product['id'] ? e($product['title'] ?? $product['name']) : ($isPrint ? 'Nuevo tamaño de copia' : 'Nuevo producto') ?></h1>
  <?php if ($product['id'] && $product['is_active']): ?><a class="btn btn-ghost btn-sm" href="<?= url($product['path']) ?>" target="_blank"><?= icon('arrow-square-out') ?>Ver en la tienda</a><?php endif ?>
</div>

<form class="admin-form" method="post" enctype="multipart/form-data" action="<?= url("/admin/productos/{$product['id']}") ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="kind" value="<?= $product['kind'] ?>">

  <div class="admin-cols is-form">
  <div>
  <section class="panel admin-form">
    <div class="admin-fields is-three">
      <?= $input('name', $isPrint ? 'Medida' : 'Nombre', 'maxlength="120" required', $isPrint ? 'Por ejemplo: 10×15.' : '') ?>
      <?= $input('price', $isPrint ? 'Precio por copia ($)' : 'Precio ($)', 'inputmode="numeric" required', 'Sin puntos ni centavos.') ?>
      <div class="field">
        <label for="category_id">Categoría</label>
        <select class="select" id="category_id" name="category_id">
          <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= $c['id'] == $product['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?>
        </select><?= $error('category_id') ?>
      </div>
      <?= $input('ready_hours', 'Listo en (horas)', 'inputmode="numeric"', '0 = no se muestra.') ?>
      <?= $input('position', 'Orden', 'inputmode="numeric"', 'Los números más bajos van primero.') ?>
      <?php if ($isPrint): ?>
        <?= $input('width_cm', 'Ancho (cm)', 'inputmode="decimal" required') ?>
        <?= $input('height_cm', 'Alto (cm)', 'inputmode="decimal" required') ?>
        <?= $input('window_width_cm', 'Ancho de la imagen (cm)', 'inputmode="decimal"', 'Solo para fotos con marco, como las tipo Polaroid. 0 = sin marco.') ?>
        <?= $input('window_height_cm', 'Alto de la imagen (cm)', 'inputmode="decimal"') ?>
        <?= $input('pack_size', 'Se vende de a', 'inputmode="numeric"', '1 = se pueden pedir sueltas. Con 2, el cliente pide 2, 4, 6...') ?>
      <?php endif ?>
    </div>
    <div class="admin-checks">
      <?= $check('is_active', 'Mostrar en la tienda') ?>
      <?= $check('has_volume_discount', 'Tiene descuento por cantidad') ?>
      <?= $check('skips_minimum', 'No cuenta para la compra mínima') ?>
      <?php if ($isPrint): ?>
        <?= $check('is_lustre_only', 'Solo en papel lustre') ?>
      <?php endif ?>
    </div>
  </section>

  <?php if (!$isPrint): ?>
  <section class="panel admin-form">
    <h2>Fotos y texto del cliente</h2>
    <div class="admin-fields">
      <div class="field">
        <label for="photo_mode">¿Lleva fotos?</label>
        <select class="select" id="photo_mode" name="photo_mode">
          <?php foreach (['none' => 'No', 'each' => 'Sí, una por unidad (imanes, pines)', 'fixed' => 'Sí, una cantidad fija por unidad'] as $key => $label): ?><option value="<?= $key ?>"<?= $key === $product['photo_mode'] ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?>
        </select>
      </div>
      <?= $input('photos_per_unit', 'Fotos por unidad', 'inputmode="numeric"', 'Solo si lleva una cantidad fija.') ?>
      <?= $input('note_label', 'Texto que escribe el cliente', 'maxlength="60" placeholder="Frase"', 'Qué se le pide, por ejemplo una frase. Vacío, no se pide.') ?>
    </div>
  </section>

  <section class="panel admin-form">
    <h2>Opciones para elegir</h2>
    <p class="muted">Colores, tamaños o modelos. Si todas cuestan lo mismo, dejá el precio vacío.</p>
    <?= $input('option_label', 'Qué se elige', 'maxlength="40" placeholder="Color"') ?>
    <div class="admin-options" id="options">
      <?php foreach ($options as $option): ?>
        <div class="admin-option">
          <input class="input" name="option_name[]" value="<?= e($option['label']) ?>" maxlength="60" placeholder="Negro" aria-label="Opción">
          <input class="input" name="option_price[]" value="<?= e($option['price']) ?>" inputmode="numeric" placeholder="Mismo precio" aria-label="Precio de la opción">
        </div>
      <?php endforeach ?>
    </div>
    <div><button class="link-btn" type="button" id="add-option">Agregar otra opción</button></div>
  </section>
  <?php endif ?>
  </div>

  <div>
  <section class="panel admin-form">
    <div class="field"><label for="description">Descripción</label><textarea class="input" id="description" name="description" rows="4"><?= e($product['description']) ?></textarea><span class="field-help"><?= $isPrint ? 'Vacío, se usa un texto general.' : 'La primera línea va arriba, junto al precio.' ?></span></div>
    <?php if (!$isPrint): ?>
      <div class="field"><label for="specs">Ficha</label><textarea class="input" id="specs" name="specs" rows="4" placeholder="Medida: 10 × 15 cm"><?= e($product['specs']) ?></textarea><span class="field-help">Un dato por línea, como «Medida: 10 × 15 cm».</span></div>
    <?php endif ?>
  </section>

  <section class="panel admin-form">
    <h2>Imágenes</h2>
    <?php if ($product['images']): ?>
      <ul class="admin-images">
        <?php foreach ($product['images'] as $image): ?>
          <li><img src="<?= asset($image['path']) ?>" alt=""><label class="check"><input type="checkbox" name="remove_images[]" value="<?= $image['id'] ?>">Quitar</label></li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
    <div class="field"><label for="images">Agregar imágenes</label><input class="input" id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple><span class="field-help">JPG, PNG o WebP, conviene cuadradas. La primera es la que se ve en los listados.</span><?= $error('images') ?></div>
  </section>
  </div>
  </div>

  <div class="admin-save"><button class="btn btn-primary" type="submit">Guardar</button></div>
</form>

<?php if ($product['id']): ?>
  <form class="admin-delete" method="post" action="<?= url("/admin/productos/{$product['id']}/borrar") ?>" data-confirm="¿Borrar este producto? Si solo querés que no se vea, ocultalo.">
    <?= csrf_field() ?><button class="link-btn is-danger" type="submit">Borrar producto</button>
  </form>
<?php endif ?>
