<?php /** @var array $order @var string $message */ ?>
<h1 style="font-size:22px;margin:0 0 12px">Hola, <?= e($order['first_name']) ?></h1>
<p><?= e($message) ?></p>
<p><a href="<?= e(absolute_url("/pedido/{$order['token']}")) ?>" style="color:#19171c;font-weight:bold">Ver mi pedido</a></p>
