<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\OrderRepository;
use App\Services\MercadoPagoAccount;
use App\Services\MercadoPagoApi;
use App\Services\MercadoPagoException;
use App\Services\MercadoPagoPayments;
use App\Services\Throttle;

/** Lleva al comprador a Mercado Pago y recibe sus avisos. */
final class MercadoPagoController
{
    public function __construct(
        private MercadoPagoApi $api,
        private MercadoPagoAccount $account,
        private MercadoPagoPayments $payments,
        private OrderRepository $orders,
        private Throttle $throttle
    ) {
    }

    public function pay(Request $request, string $token): Response
    {
        $order = $this->orders->byToken($token) ?? throw HttpException::notFound();
        $this->throttle->hit('mercadopago', 20, 15);
        try {
            $url = $this->payments->checkoutUrl($order);
        } catch (MercadoPagoException $e) {
            error_log($e->getMessage());
            return Response::redirect("/pedido/$token?pago=error");
        }
        return $url === null ? Response::redirect("/pedido/$token") : Response::external($url);
    }

    /** Si algo falla responde con un error, y Mercado Pago vuelve a avisar más tarde. */
    public function webhook(Request $request): Response
    {
        $dataId = $request->query('data_id');   // llega como data.id: PHP cambia el punto
        if (!$this->api->isSigned($request->header('X-Signature'), $request->header('X-Request-Id'), $dataId)) {
            return Response::json(['error' => 'Firma inválida.'], 401);
        }
        $type = $request->query('type') ?: (string) ($request->json()['type'] ?? '');
        try {
            if ($type === 'order' && $dataId !== '') {
                $this->payments->sync($dataId);
            } elseif ($type === 'mp-connect') {   // el dueño dio o quitó el permiso
                $this->account->verify();
            }
        } catch (MercadoPagoException $e) {
            error_log($e->getMessage());
            return Response::json(['error' => 'No se pudo consultar.'], 502);
        }
        return Response::json(['ok' => true]);
    }
}
