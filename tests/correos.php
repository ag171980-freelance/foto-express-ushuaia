<?php
/* Arma todos los mails con datos inventados y controla que no les falte ninguna imagen. No manda nada.
   Uso: php tests/correos.php [carpeta donde guardarlos para verlos en el navegador] */
declare(strict_types=1);

$container = require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\View;
use App\Services\EmailImages;
use App\Services\OrderStatus;

$order = [
    'id' => 1, 'number' => 'FE-1001', 'token' => str_repeat('a', 32), 'state' => OrderStatus::AwaitingPayment, 'first_name' => 'María', 'last_name' => 'Núñez',
    'phone' => '2901 40-0000', 'email' => 'maria@example.com', 'payment_method' => 'mercadopago', 'paid_at' => null, 'is_pickup' => 1, 'is_urgent' => 0, 'ready_hours' => 24,
    'shipping_name' => 'Retiro en sucursal', 'shipping_cost' => 0, 'address' => 'Kuanip 1', 'city' => 'Tolhuin',
    'volume_discount' => 3000, 'coupon_discount' => 0, 'minimum_adjustment' => 0, 'urgent_cost' => 0, 'payment_fee' => 0, 'total' => 41000,
    'items' => [
        ['quantity' => 12, 'name' => 'Foto 10×15', 'details' => 'Lustre, sin borde', 'unit_price' => 2500],
        ['quantity' => 1, 'name' => 'Taza personalizada', 'details' => 'Mágica, diseño Foto completa, con el texto “Feliz día <3”', 'unit_price' => 14000],
    ],
];
$mails = [
    'compra-mercadopago' => ['order-placed', ['order' => $order]],
    'compra-transferencia' => ['order-placed', ['order' => ['payment_method' => 'transferencia'] + $order]],
    'compra-local' => ['order-placed', ['order' => ['payment_method' => 'local'] + $order]],
    'pagado' => ['order-status', ['order' => ['state' => OrderStatus::InProduction] + $order]],
    'listo' => ['order-status', ['order' => ['state' => OrderStatus::Ready] + $order]],
    'enviado' => ['order-status', ['order' => ['state' => OrderStatus::Shipped, 'is_pickup' => 0, 'shipping_name' => 'Tolhuin'] + $order]],
    'entregado' => ['order-status', ['order' => ['state' => OrderStatus::Delivered] + $order]],
    'correccion' => ['order-corrected', ['order' => ['state' => OrderStatus::InProduction] + $order, 'message' => 'María, te avisamos por error que tu pedido estaba listo. Todavía lo estamos preparando y te avisamos cuando puedas retirarlo.']],
    'por-vencer' => ['order-unpaid', ['order' => $order, 'message' => 'María, todavía no recibimos el pago. Si no lo pagás, mañana lo cancelamos y borramos sus fotos.']],
    'vencido' => ['order-expired', ['order' => $order, 'message' => 'María, pasaron 7 días y no recibimos el pago. No te cobramos nada. Si todavía lo querés, podés hacerlo de nuevo en la web.']],
    'local-sin-pagar' => ['unpaid-admin', ['days' => 7, 'orders' => [['payment_method' => 'transferencia', 'created_at' => '2026-12-20 10:00:00'] + $order, ['payment_method' => 'local', 'created_at' => '2026-12-21 10:00:00', 'number' => 'FE-1002'] + $order]]],
    'local-pedido' => ['order-admin', ['order' => ['paid_at' => '2027-01-01 10:00:00', 'is_urgent' => 1] + $order]],
    'local-pago' => ['payment-review', ['order' => $order, 'text' => 'Se devolvió el pago de este pedido.']],
    'local-consulta' => ['contact', ['message' => ['reason' => array_key_first(App\Repositories\ContentRepository::REASONS), 'name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '', 'order_number' => '', 'body' => "Hola.\n¿Abren hoy?"]]],
    'clave' => ['password-reset', ['link' => 'https://example.com/recuperar/abc']],
    'clave-panel' => ['password-reset', ['link' => 'https://example.com/admin/recuperar/abc', 'lead' => 'Es la que usás para entrar al panel del local. El enlace vence en una hora y sirve una sola vez.']],
];
$images = $container->get(EmailImages::class);
$failures = 0;
foreach ($mails as $name => [$template, $data]) {
    $html = $container->get(View::class)->render("emails/$template", $data + ['subject' => $name, 'preview' => ''], 'layouts/email');
    $used = $images->take();
    preg_match_all('/src="([^"]*)"/', $html, $sources);
    foreach (array_unique($sources[1]) as $source) {
        [$content] = $used[substr($source, 4)] ?? [''];
        if (!str_starts_with($source, 'cid:') || !getimagesizefromstring($content ?: 'x')) {
            echo "MAL: $name, imagen $source\n";
            $failures++;
        }
    }
    if (isset($argv[1])) {
        $html = preg_replace_callback('/cid:([^"]+)/', static fn ($m) => "data:{$used[$m[1]][1]};base64," . base64_encode($used[$m[1]][0]), $html);
        file_put_contents("$argv[1]/$name.html", $html);
    }
    printf("%s: %d imágenes, %d KB\n", $name, count($used), array_sum(array_map(static fn ($i) => strlen($i[0]), $used)) / 1024);
}
echo $failures ? "$failures errores.\n" : 'Todo bien: ' . count($mails) . " mails.\n";
exit($failures ? 1 : 0);
