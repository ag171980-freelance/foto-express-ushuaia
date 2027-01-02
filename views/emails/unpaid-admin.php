<?php /** @var array[] $orders @var int $days */ ?>
<?= $this->partial('emails/_title', [
    'icon' => 'hourglass-medium',
    'title' => count($orders) === 1 ? 'Hay un pedido sin pagar' : 'Hay ' . count($orders) . ' pedidos sin pagar',
    'lead' => "Pasaron más de $days días. Si ya te pagaron, confirmalo en el panel. Si no, podés cancelarlo. No se cancela solo.",
]) ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e9e9ee">
  <?php foreach ($orders as $order): ?>
    <tr>
      <td style="padding:10px 0;border-bottom:1px solid #e9e9ee"><a href="<?= e(absolute_url("/admin/pedidos/{$order['id']}")) ?>" style="color:#19171c;font-weight:bold"><?= e($order['number']) ?></a><br><?= e("{$order['first_name']} {$order['last_name']}, {$order['phone']}") ?><br><span style="color:#5b5866"><?= e(App\Services\PaymentMethods::NAMES[$order['payment_method']]) ?>, <?= date_es($order['created_at']) ?></span></td>
      <td align="right" style="padding:10px 0;border-bottom:1px solid #e9e9ee;white-space:nowrap;vertical-align:top;font-weight:bold"><?= money((int) $order['total']) ?></td>
    </tr>
  <?php endforeach ?>
</table>
<?= $this->partial('emails/_button', ['href' => absolute_url('/admin?estado=pago'), 'label' => 'Ver los pedidos sin pagar']) ?>
