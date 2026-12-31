<?php
/* Firma de los avisos, lectura de los pagos y renovación del permiso. No llama a Mercado Pago ni usa la base.
   Uso: php tests/mercadopago.php */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Config;
use App\Services\MercadoPagoAccount;
use App\Services\MercadoPagoApi;
use App\Services\MercadoPagoPayments;

$failures = 0;
$check = static function (string $what, mixed $actual, mixed $expected) use (&$failures): void {
    if ($actual !== $expected) {
        echo "MAL: $what. Dio " . var_export($actual, true) . ' y no ' . var_export($expected, true) . "\n";
        $failures++;
    }
};

// Avisos: la firma se calcula con el id en minúsculas, el id del envío y la hora.
$api = new MercadoPagoApi(new Config(['mercadopago' => ['client_id' => '1', 'client_secret' => 's', 'webhook_secret' => 'clave']]));
$id = 'ORD01JQ4S4KY8HWQ6NA5PXB65B3D3';
$sign = static fn (string $manifest, string $key = 'clave'): string => 'ts=1742505638683,v1=' . hash_hmac('sha256', $manifest, $key);
$good = $sign('id:ord01jq4s4ky8hwq6na5pxb65b3d3;request-id:abc;ts:1742505638683;');
$check('firma buena', $api->isSigned($good, 'abc', $id), true);
$check('firma sin id de envío', $api->isSigned($sign('id:ord01jq4s4ky8hwq6na5pxb65b3d3;ts:1742505638683;'), '', $id), true);
$check('firma de otro cobro', $api->isSigned($good, 'abc', 'ORD02'), false);
$check('firma con otra clave', $api->isSigned($sign('id:ord01jq4s4ky8hwq6na5pxb65b3d3;request-id:abc;ts:1742505638683;', 'otra'), 'abc', $id), false);
$check('sin firma', $api->isSigned('', 'abc', $id), false);
$check('firma mal armada', $api->isSigned('ts,v1', 'abc', $id), false);
$noSecret = new MercadoPagoApi(new Config(['mercadopago' => ['client_id' => '1', 'client_secret' => 's']]));
$check('sin clave cargada no se acepta nada', $noSecret->isSigned($sign('id:ord01jq4s4ky8hwq6na5pxb65b3d3;request-id:abc;ts:1742505638683;', ''), 'abc', $id), false);

// Modo de prueba: solo cuentas y mails de prueba. En real, el mail del cliente no se toca.
$testApi = new MercadoPagoApi(new Config(['mercadopago' => ['client_id' => '1', 'client_secret' => 's', 'test' => true]]));
foreach (['true' => 'token', 'false' => ''] as $mode => $expected) {
    $withToken = new MercadoPagoApi(new Config(['mercadopago' => ['client_id' => '1', 'client_secret' => 's', 'test' => $mode === 'true', 'test_token' => 'token']]));
    $check("token de prueba con test en $mode", $withToken->testToken(), $expected);
}
$check('mail real en modo de prueba', $testApi->payerEmail('ana@gmail.com'), 'comprador@testuser.com');
$check('mail de prueba en modo de prueba', $testApi->payerEmail('test_1@testuser.com'), 'test_1@testuser.com');
$check('mail real en modo real', $api->payerEmail('ana@gmail.com'), 'ana@gmail.com');
$check('usuario de prueba', MercadoPagoApi::isTestUser(['nickname' => 'TESTUSER7373015467973291144']), true);
$check('usuario real', MercadoPagoApi::isTestUser(['nickname' => 'FOTOEXPRESS', 'tags' => ['normal']]), false);
$check('usuario sin datos', MercadoPagoApi::isTestUser([]), false);

$check('dirección para pagar', MercadoPagoApi::isCheckoutUrl('https://www.mercadopago.com.ar/checkout/v1/redirect?order_id=1'), true);
foreach (['http://www.mercadopago.com.ar/x', 'https://mercadopago.com.ar.otro.com/x', 'https://otromercadopago.com/x', 'javascript:alert(1)', ''] as $url) {
    $check("dirección ajena $url", MercadoPagoApi::isCheckoutUrl($url), false);
}

// Qué se hace con cada respuesta. Solo un pago acreditado, por el total y a la cuenta del local, deja pago el pedido.
$paid = ['status' => 'processed', 'status_detail' => 'accredited', 'total_amount' => '15000.00', 'currency' => 'ARS', 'external_reference' => 'FE-1005', 'user_id' => '77'];
$cases = [
    'acreditado' => [[], 'pago'],
    'importe sin decimales' => [['total_amount' => '15000'], 'pago'],
    'cuenta como número' => [['user_id' => 77], 'pago'],
    'pagó menos' => [['total_amount' => '1500.00'], 'importe'],
    'pagó con centavos de menos' => [['total_amount' => '14999.99'], 'importe'],
    'sin importe' => [['total_amount' => null], 'importe'],
    'otra moneda' => [['currency' => 'USD'], 'importe'],
    'otro pedido' => [['external_reference' => 'FE-1006'], 'importe'],
    'otra cuenta' => [['user_id' => '78'], 'importe'],
    'recién creado' => [['status' => 'created', 'status_detail' => 'created'], 'abierto'],
    'creado con detalle acreditado' => [['status' => 'created'], 'abierto'],
    'en revisión' => [['status' => 'processing', 'status_detail' => 'pending_review_manual'], 'abierto'],
    'autorizado sin cobrar' => [['status' => 'action_required', 'status_detail' => 'waiting_capture'], 'abierto'],
    'rechazado' => [['status' => 'failed', 'status_detail' => 'insufficient_amount'], 'abierto'],
    'devuelto' => [['status' => 'refunded', 'status_detail' => 'refunded'], 'devuelto'],
    'devuelto en parte' => [['status_detail' => 'partially_refunded'], 'devuelto'],
    'desconocido' => [['status' => 'charged_back', 'status_detail' => 'in_process'], 'desconocido'],
];
foreach ($cases as $name => [$change, $expected]) {
    $check($name, MercadoPagoPayments::outcome($change + $paid, 15000, 'FE-1005', '77'), $expected);
}
$check('respuesta vacía', MercadoPagoPayments::outcome([], 15000, 'FE-1005', '77'), 'abierto');

// Comprobante: se guarda el pago que entró, no los intentos rechazados.
$details = MercadoPagoPayments::paymentDetails(['transactions' => ['payments' => [
    ['id' => 'PAY1', 'status' => 'failed', 'amount' => '15000'],
    ['id' => 'PAY2', 'status' => 'processed', 'amount' => '15000', 'paid_amount' => '16500.50', 'reference_id' => '197', 'payment_method' => ['id' => 'master', 'type' => 'credit_card', 'installments' => 3]],
]]]);
$check('pago que entró', $details, ['operation' => '197', 'paid' => '16500.50', 'method' => 'master', 'type' => 'credit_card', 'installments' => 3]);
$check('medio con cuotas', MercadoPagoPayments::methodLabel($details), 'Mastercard crédito, 3 cuotas');
$check('medio débito', MercadoPagoPayments::methodLabel(['method' => 'debvisa', 'type' => 'debit_card', 'installments' => 1]), 'Visa débito');
$check('dinero en cuenta', MercadoPagoPayments::methodLabel(['method' => 'account_money', 'type' => 'account_money', 'installments' => 1]), 'Dinero en cuenta');
$check('sin pagos', MercadoPagoPayments::paymentDetails([]), null);
$check('solo rechazados', MercadoPagoPayments::paymentDetails(['transactions' => ['payments' => [['status' => 'failed']]]]), null);

// El permiso dura 180 días: se renueva cuando faltan menos de 45 y, si falla, espera antes de volver a probar.
$now = strtotime('2027-01-01 12:00:00');
$row = static fn (int $days, ?int $triedHoursAgo): array => [
    'expires_at' => date('Y-m-d H:i:s', $now + $days * 86400),
    'renew_tried_at' => $triedHoursAgo === null ? null : date('Y-m-d H:i:s', $now - $triedHoursAgo * 3600),
];
$check('faltan 100 días', MercadoPagoAccount::shouldRenew($row(100, null), $now), false);
$check('faltan 20 días', MercadoPagoAccount::shouldRenew($row(20, null), $now), true);
$check('probó hace una hora', MercadoPagoAccount::shouldRenew($row(20, 1), $now), false);
$check('probó ayer', MercadoPagoAccount::shouldRenew($row(20, 24), $now), true);

echo $failures ? "$failures con problemas.\n" : 'Todo bien: ' . count($cases) . " respuestas, firmas y renovación.\n";
exit($failures ? 1 : 0);
