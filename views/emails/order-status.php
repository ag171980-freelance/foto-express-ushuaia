<?php
/** Pago recibido, listo para retirar o en camino. @var array $order Con el estado nuevo. */
use App\Services\OrderStatus;

$isReady = $order['state'] === OrderStatus::Ready;
$time = $order['is_urgent'] ? (string) setting('urgent_time') : ($order['ready_hours'] ? "{$order['ready_hours']} hs" : '');
[$icon, $tone, $title, $lead] = match ($order['state']) {
    OrderStatus::InProduction => ['check', 'ok', '¡Recibimos tu pago!', "Gracias, {$order['first_name']}. Ya estamos imprimiendo tu pedido." . ($time ? " Va a estar listo en $time y te avisamos." : ' Te avisamos cuando esté listo.')],
    OrderStatus::Ready => ['storefront', 'ok', '¡Tu pedido está listo!', "{$order['first_name']}, ya podés pasar a buscarlo."],
    OrderStatus::Shipped => ['truck', '', 'Tu pedido está en camino', "{$order['first_name']}, ya salió para {$order['address']}, {$order['city']}."],
};
$maps = (string) setting('maps_url');
$link = absolute_url("/pedido/{$order['token']}");
?>
<?= $this->partial('emails/_steps', ['order' => $order]) ?>
<?= $this->partial('emails/_title', compact('icon', 'tone', 'title', 'lead')) ?>
<?php if ($isReady): ?>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#e1f3e8" style="background:#e1f3e8;border-radius:12px"><tr><td align="center" style="padding:20px 18px;text-align:center">
    <p style="margin:0;font-size:14px;color:#17703f;font-weight:bold">Retiralo en</p>
    <p style="margin:4px 0 0;font-size:19px;line-height:1.3;font-weight:bold"><?= e(app(App\Services\Settings::class)->fullAddress()) ?></p>
    <p style="margin:4px 0 0"><?= e(setting('hours')) ?></p>
  </td></tr></table>
  <p style="margin:18px 0 6px;text-align:center">Traé tu <b>DNI</b> y el número de pedido: <b style="white-space:nowrap"><?= e($order['number']) ?></b>.</p>
  <?= $maps ? $this->partial('emails/_button', ['href' => $maps, 'label' => 'Cómo llegar']) : '' ?>
  <p style="margin:18px 0 0;text-align:center"><a href="<?= e($link) ?>" style="color:#19171c;font-weight:bold">Ver mi pedido</a></p>
<?php else: ?>
  <?= $this->partial('emails/_order', ['order' => $order]) ?>
  <?= $this->partial('emails/_button', ['href' => $link, 'label' => 'Ver mi pedido']) ?>
<?php endif ?>
