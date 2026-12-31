<?php
/** @var array $order */
$rows = [['Total', money((int) $order['total']), (string) $order['total']]];
foreach (['Alias' => 'bank_alias', bank_code_label() => 'bank_cbu'] as $label => $key) {
    if (setting($key)) {
        $rows[] = [$label, (string) setting($key), (string) setting($key)];
    }
}
?>
<div class="bank">
  <?php foreach ($rows as [$label, $shown, $value]): ?>
    <div class="r"><span><?= $label ?></span><span class="copy-val"><b><?= e($shown) ?></b><button class="icon-btn copy-btn" type="button" data-copy="<?= e($value) ?>" aria-label="Copiar <?= lc_first($label) ?>"><?= icon('copy') ?></button></span></div>
  <?php endforeach ?>
  <?php foreach (['Banco' => 'bank_name', 'Titular' => 'bank_holder'] as $label => $key): ?>
    <?php if (setting($key)): ?><div class="r"><span><?= $label ?></span><b><?= e(setting($key)) ?></b></div><?php endif ?>
  <?php endforeach ?>
</div>
<?php if (!setting('bank_alias') && !setting('bank_cbu')): ?><p>Escribinos por WhatsApp y te pasamos los datos de la cuenta.</p><?php endif ?>
