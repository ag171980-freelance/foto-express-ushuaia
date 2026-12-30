<?php
/** @var array $product @var int $maxPercent */
$isPrint = $product['kind'] === 'print';
$prices = array_filter(array_column($product['options'], 'price'), static fn ($p) => $p !== null);
$from = min([(int) $product['price'], ...$prices]);
$note = match (true) {
    $isPrint && $product['pack_size'] > 1 => ["Se venden de a {$product['pack_size']}", ''],
    $product['has_volume_discount'] && $maxPercent > 0 => ["Hasta $maxPercent% menos por cantidad", ' ok'],
    $isPrint && $product['ready_hours'] > 0 => ["Listo en {$product['ready_hours']} hs", ''],
    !$isPrint && $product['photo_mode'] !== 'none' => ['Con tu foto', ''],
    default => null,
};
?>
<article class="pcard has-link">
  <div class="pc-img"><?php if ($product['image']): ?><img src="<?= asset($product['image']) ?>" alt="" loading="lazy" width="300" height="300"><?php endif ?></div>
  <div class="pc-body">
    <h3 class="pc-name"><a class="pc-link" href="<?= url($product['path']) ?>"><?= e($product['title']) ?></a></h3>
    <div class="pc-price"><?= $prices ? '<span class="pc-from">desde</span> ' : '' ?><?= money($from) ?><?= $isPrint ? ' <span class="pc-from">c/u</span>' : '' ?></div>
    <?php if ($note): ?><span class="pc-note<?= $note[1] ?>"><?= e($note[0]) ?></span><?php endif ?>
  </div>
  <div class="pc-cta">
    <?php if ($isPrint): ?>
      <a class="btn btn-primary btn-sm" href="<?= url($product['path']) ?>" tabindex="-1"><?= icon('upload-simple') ?>Subir fotos</a>
    <?php else: ?>
      <a class="btn btn-ghost btn-sm" href="<?= url($product['path']) ?>" tabindex="-1">Ver producto</a>
    <?php endif ?>
  </div>
</article>
