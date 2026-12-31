<?php
/** @var array $order */
$isTransfer = $order['payment_method'] === 'transferencia';
?>
<h1 style="font-size:22px;margin:0 0 12px">Recibimos tu pedido, <?= e($order['first_name']) ?></h1>
<p>Tu número de pedido es <b><?= e($order['number']) ?></b>.</p>
<?php if ($isTransfer): ?>
  <p>Para terminar, transferí <b><?= money((int) $order['total']) ?></b> y mandanos el comprobante por WhatsApp. Empezamos cuando se acredita.</p>
  <p>
    <?php foreach (['Alias' => 'bank_alias', bank_code_label() => 'bank_cbu', 'Banco' => 'bank_name', 'Titular' => 'bank_holder'] as $label => $key): ?>
      <?php if (setting($key)): ?><?= $label ?>: <b><?= e(setting($key)) ?></b><br><?php endif ?>
    <?php endforeach ?>
  </p>
<?php elseif ($order['payment_method'] === 'mercadopago'): ?>
  <p>Si todavía no lo pagaste, podés hacerlo con Mercado Pago desde la página de tu pedido. Lo imprimimos cuando se acredita.</p>
<?php else: ?>
  <p>Pasá por <b><?= e(app(App\Services\Settings::class)->fullAddress()) ?></b> y aboná <b><?= money((int) $order['total']) ?></b> en efectivo, débito o crédito. Imprimimos tus fotos una vez abonadas.</p>
<?php endif ?>
<?= $this->partial('emails/_order', ['order' => $order]) ?>
<p><a href="<?= e(absolute_url("/pedido/{$order['token']}")) ?>" style="color:#19171c;font-weight:bold">Ver mi pedido</a></p>
