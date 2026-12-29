<?php /** @var array $items Pares [texto, dirección]; el último es la página actual. */ ?>
<nav class="crumbs" aria-label="Estás en">
  <a href="<?= url('/') ?>">Inicio</a>
  <?php foreach ($items as $i => [$label, $path]): ?>
    <?= icon('caret-right') ?>
    <?php if ($path): ?><a href="<?= url($path) ?>"><?= e($label) ?></a><?php else: ?><span<?= $i === array_key_last($items) ? ' aria-current="page"' : '' ?>><?= e($label) ?></span><?php endif ?>
  <?php endforeach ?>
</nav>
