<?php
/** @var array $order @var bool $isNew @var ?array $customer
 *  @var string $payStage Cómo está el pago de Mercado Pago, si falta @var bool $payError No se pudo abrir Mercado Pago */
use App\Services\OrderStatus;
use App\Services\PaymentMethods;

$status = $order['state'];
$isUnpaid = $status === OrderStatus::AwaitingPayment;
$isReady = $status === OrderStatus::Ready;
$isTransfer = $order['payment_method'] === 'transferencia' && $isUnpaid;
$isLocal = $order['payment_method'] === 'local' && $isUnpaid;
$canPayOnline = in_array($payStage, ['pagar', 'rechazado'], true);
$isPickup = (bool) $order['is_pickup'];
$hasAccount = setting('bank_alias') || setting('bank_cbu');
$address = app(App\Services\Settings::class)->fullAddress();
$hours = (string) setting('hours');
$ready = $order['is_urgent'] ? (string) setting('urgent_time') : ($order['ready_hours'] ? "{$order['ready_hours']} hs" : '');

// El título dice qué está pasando y la bajada, qué hay que hacer o esperar.
[$title, $lead] = match ($status) {
    OrderStatus::AwaitingPayment => ['Esperamos tu pago', match (true) {
        $isTransfer && $hasAccount => 'Transferí el total y mandanos el comprobante. Lo imprimimos cuando se acredita.',
        $isTransfer => 'Escribinos y te pasamos los datos para transferir. Lo imprimimos cuando se acredita.',
        $isLocal => 'Pagalo en la sucursal en efectivo, con débito o con crédito. Lo imprimimos una vez abonado.',
        default => 'Lo imprimimos cuando se acredita.',
    }],
    OrderStatus::InProduction => ['Lo estamos imprimiendo', $ready ? "Va a estar listo en $ready y te avisamos por WhatsApp." : 'Te avisamos por WhatsApp cuando esté listo.'],
    OrderStatus::Ready => ['¡Tu pedido está listo!', ''],
    OrderStatus::Shipped => ['Tu pedido está en camino', 'Ya salió para tu domicilio.'],
    OrderStatus::Delivered => ['Pedido entregado', '¡Gracias por tu compra!'],
    OrderStatus::Cancelled => ['Pedido cancelado', 'Si tenés alguna duda, escribinos.'],
};
[$title, $lead] = match (true) {
    $payStage === '' => [$title, $lead],
    $payError => ['No pudimos abrir Mercado Pago', 'Tu pedido quedó guardado. Probá de nuevo en un rato o escribinos.'],
    $payStage === 'revision' => ['Estamos confirmando tu pago', 'Mercado Pago lo está procesando. Apenas se acredita, lo imprimimos.'],
    $payStage === 'rechazado' => ['No se pudo hacer el pago', 'Mercado Pago lo rechazó. Probá con otra tarjeta o con dinero en cuenta.'],
    $payStage === 'sin-conexion' => ['Falta el pago', 'Ahora no podemos cobrarlo con Mercado Pago. Escribinos y lo resolvemos.'],
    default => ['Falta el pago', 'Tu pedido está guardado. Lo imprimimos cuando se acredita el pago.'],
};
if ($isNew) {
    $title = "¡Gracias, {$order['first_name']}!";
    $lead = "Recibimos tu pedido. $lead" . ($order['email'] ? '' : ' Guardá esta página para seguirlo.');
}

// Datos sueltos: [etiqueta, valor, segunda línea, se puede copiar]
$facts = [['Pedido', $order['number'], '', false]];
$facts[] = ['Medio de pago', PaymentMethods::NAMES[$order['payment_method']], '', false];
if ($isTransfer) {
    foreach (['Alias' => 'bank_alias', bank_code_label() => 'bank_cbu', 'Banco' => 'bank_name', 'Titular' => 'bank_holder'] as $label => $key) {
        if (setting($key)) {
            $facts[] = [$label, (string) setting($key), '', in_array($label, ['Alias', 'CBU', 'CVU'], true)];
        }
    }
}
if ($status->isOpen() && !$isReady) {
    $facts[] = $isPickup ? ['Retiro', $address, $hours, false] : ['Envío', "{$order['address']}, {$order['city']}", '', false];
}
if ($isNew) {
    $facts[] = ['Te avisamos al', $order['phone'], '', false];
}

// Un solo botón principal: lo que toca hacer ahora.
$maps = (string) setting('maps_url');
$home = $customer ? [url('/cuenta#pedidos'), 'Ver mis pedidos'] : [url('/'), 'Volver al inicio'];
$whatsapp = $isTransfer ? whatsapp_url($hasAccount
    ? "Hola, les mando el comprobante del pedido {$order['number']}"
    : "Hola, quiero transferir el pago del pedido {$order['number']}. ¿Me pasan los datos de la cuenta?") : '';
$hasMap = ($isReady || ($isLocal && $isPickup)) && $maps !== '';
$contact = whatsapp_url("Hola, tengo una consulta por el pedido {$order['number']}");
$tone = $isNew || $isReady || $status === OrderStatus::Delivered ? 'is-ok' : ($status === OrderStatus::Cancelled ? 'is-off' : '');
?>
<main class="container">
  <div class="done-wrap">
    <?= $this->partial('partials/order-steps', ['order' => $order]) ?>
    <div class="done-box"<?= $payStage === 'revision' ? ' data-wait-payment' : '' ?>>
      <div class="done-title">
        <span class="done-icon <?= $tone ?>"><?= icon($isNew ? 'check' : $status->icon()) ?></span>
        <h1><?= e($title) ?></h1>
        <?php if ($lead): ?><p class="order-no"><?= e($lead) ?></p><?php endif ?>
      </div>

      <?php if ($isReady): ?>
        <div class="done-ready">
          <h2>Ya podés pasar a buscarlo</h2>
          <p><b><?= e($address) ?></b><br><?= e($hours) ?></p>
          <p>Traé tu DNI y el número de pedido.</p>
        </div>
      <?php endif ?>

      <div class="done-items">
      <ul>
        <?php foreach ($order['items'] as $item): ?>
          <li>
            <span class="done-thumb"><?php if ($item['image']): ?><img src="<?= asset($item['image']) ?>" alt="" width="56" height="56"><?php else: ?><?= icon('image') ?><?php endif ?></span>
            <p><b><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?></b><?php if ($item['details']): ?><small><?= e($item['details']) ?></small><?php endif ?></p>
            <span class="done-price"><?= money((int) $item['unit_price'] * (int) $item['quantity']) ?></span>
          </li>
        <?php endforeach ?>
      </ul>
      <?= $this->partial('partials/order-totals', ['order' => $order, 'showItems' => false, 'canCopy' => $isTransfer]) ?>
      </div>

      <dl class="done-facts">
          <?php foreach ($facts as [$label, $value, $note, $canCopy]): ?>
            <div><dt><?= $label ?></dt><dd><?= e($value) ?><?php if ($canCopy): ?><button class="icon-btn copy-btn" type="button" data-copy="<?= e($value) ?>" aria-label="Copiar <?= $label ?>"><?= icon('copy') ?></button><?php endif ?><?php if ($note): ?><small><?= e($note) ?></small><?php endif ?></dd></div>
          <?php endforeach ?>
      </dl>

      <div class="done-actions">
        <?php if ($whatsapp): ?>
          <a class="btn btn-wa btn-block" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i><?= $hasAccount ? 'Mandar el comprobante' : 'Pedir los datos para transferir' ?></a>
        <?php elseif ($canPayOnline): ?>
          <a class="btn btn-primary btn-block" href="<?= url("/pedido/{$order['token']}/pagar") ?>"><?= $payError || $payStage === 'rechazado' ? 'Probar de nuevo' : 'Pagar con Mercado Pago' ?></a>
        <?php elseif ($hasMap): ?>
          <a class="btn btn-primary btn-block" href="<?= e($maps) ?>" target="_blank" rel="noopener"><i class="i-pin" aria-hidden="true"></i>Cómo llegar</a>
        <?php else: ?>
          <a class="btn btn-ghost btn-block" href="<?= e($home[0]) ?>"><?= $home[1] ?></a>
        <?php endif ?>
        <p class="done-links">
          <?php if ($whatsapp || $hasMap || $canPayOnline): ?><a href="<?= e($home[0]) ?>"><?= $home[1] ?></a><?php endif ?>
          <?php if ($contact && !$whatsapp): ?><a href="<?= e($contact) ?>" target="_blank" rel="noopener">Tengo una duda</a><?php endif ?>
        </p>
      </div>
    </div>
  </div>
</main>
