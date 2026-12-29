<?php
/** @var int $active */
$steps = [['/carrito', 'Carrito'], ['/datos', 'Tus datos'], ['/pago', 'Pago']];
?>
<ol class="steps" aria-label="Pasos de la compra">
  <?php foreach ($steps as $i => [$path, $label]): ?>
    <?php if ($i > 0): ?><li class="step-line" aria-hidden="true"></li><?php endif ?>
    <?php if ($i < $active): ?>
      <li class="step done"><a href="<?= url($path) ?>"><span class="step-dot"><?= icon('check') ?></span><span class="step-label"><?= $label ?></span></a></li>
    <?php else: ?>
      <li class="step <?= $i === $active ? 'current' : 'todo' ?>"<?= $i === $active ? ' aria-current="step"' : '' ?>><span class="step-dot"><?= $i + 1 ?></span><span class="step-label"><?= $label ?></span></li>
    <?php endif ?>
  <?php endforeach ?>
</ol>
