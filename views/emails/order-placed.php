<?php
/** @var array $order */
$isTransfer = $order['payment_method'] === 'transferencia';
$isOnline = $order['payment_method'] === App\Services\MercadoPagoPayments::METHOD;
$total = money((int) $order['total']);
$account = array_filter(array_map(
    static fn ($key) => (string) setting($key),
    ['Alias' => 'bank_alias', bank_code_label() => 'bank_cbu', 'Banco' => 'bank_name', 'Titular' => 'bank_holder']
));
$lead = match (true) {
    $isTransfer && $account => "Para terminar, transferí $total y mandanos el comprobante por WhatsApp. Lo imprimimos cuando se acredita.",
    $isTransfer => "Para terminar, falta la transferencia de $total. Escribinos y te pasamos los datos de la cuenta.",
    $isOnline => 'Si todavía no lo pagaste, podés hacerlo con Mercado Pago desde la página de tu pedido. Lo imprimimos cuando se acredita.',
    default => "Pasá por el local y aboná $total en efectivo, con débito o con crédito. Lo imprimimos una vez abonado.",
};
$whatsapp = $isTransfer ? whatsapp_url($account ? "Hola, les mando el comprobante del pedido {$order['number']}" : "Hola, quiero transferir el pago del pedido {$order['number']}. ¿Me pasan los datos de la cuenta?") : '';
?>
<?= $this->partial('emails/_steps', ['order' => $order]) ?>
<?= $this->partial('emails/_title', ['icon' => 'hourglass-medium', 'title' => "Recibimos tu pedido, {$order['first_name']}", 'lead' => $lead]) ?>
<?php if ($isTransfer && $account): ?>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f3f3f5" style="background:#f3f3f5;border-radius:12px"><tr><td style="padding:16px 18px">
    <?php foreach ($account as $label => $value): ?><?= $label ?>: <b><?= e($value) ?></b><br><?php endforeach ?>
  </td></tr></table>
<?php endif ?>
<?= $this->partial('emails/_order', ['order' => $order]) ?>
<?= $whatsapp ? $this->partial('emails/_button', ['href' => $whatsapp, 'label' => $account ? 'Mandar el comprobante por WhatsApp' : 'Pedir los datos por WhatsApp', 'color' => '#17703f']) : '' ?>
<?= $this->partial('emails/_button', ['href' => absolute_url("/pedido/{$order['token']}"), 'label' => $isOnline ? 'Ver o pagar mi pedido' : 'Ver mi pedido']) ?>
