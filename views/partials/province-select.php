<?php
/** @var string $value @var string $error */
$provinces = ['Tierra del Fuego', 'Buenos Aires', 'Catamarca', 'Chaco', 'Chubut', 'Ciudad Autónoma de Buenos Aires', 'Córdoba', 'Corrientes', 'Entre Ríos', 'Formosa', 'Jujuy', 'La Pampa', 'La Rioja', 'Mendoza', 'Misiones', 'Neuquén', 'Río Negro', 'Salta', 'San Juan', 'San Luis', 'Santa Cruz', 'Santa Fe', 'Santiago del Estero', 'Tucumán'];
?>
<div class="field span-2">
  <label for="f-province">Provincia</label>
  <select class="select" id="f-province" name="province" autocomplete="address-level1">
    <option value="">Elegí una opción</option>
    <?php foreach ($provinces as $province): ?><option<?= $province === ($value ?? '') ? ' selected' : '' ?>><?= $province ?></option><?php endforeach ?>
  </select>
  <span class="field-error" hidden></span>
</div>
