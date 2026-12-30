<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Repositories\SalesRepository;
use App\Services\CustomerAuth;
use App\Services\OrderService;
use App\Services\PaymentMethods;
use App\Services\ShopData;
use App\Services\Throttle;

/** Carrito, datos, pago y confirmación. */
final class CheckoutController
{
    public function __construct(
        private View $view,
        private ShopData $shopData,
        private OrderService $orderService,
        private OrderRepository $orders,
        private SalesRepository $sales,
        private PaymentMethods $payments,
        private CustomerAuth $auth,
        private Throttle $throttle,
        private Session $session
    ) {
    }

    public function cart(): Response
    {
        return $this->page('shop/cart', ['title' => 'Tu carrito', 'page' => 'cart']);
    }

    public function buyer(): Response
    {
        return $this->page('shop/buyer', ['title' => 'Tus datos', 'page' => 'buyer', 'minimalHeader' => true, 'customer' => $this->auth->user()]);
    }

    public function payment(): Response
    {
        return $this->page('shop/payment', ['title' => 'Forma de pago', 'page' => 'payment', 'minimalHeader' => true], ['payments' => $this->payments->available()]);
    }

    public function coupon(Request $request): Response
    {
        $this->throttle->hit('coupon', 30, 15);   // para que no se puedan adivinar códigos
        $code = $request->json()['code'] ?? '';
        $coupon = $this->sales->coupon(is_string($code) ? trim($code) : '')
            ?? throw new HttpException(404, 'Ese cupón no existe o ya venció.');
        return Response::json(['code' => $coupon['code'], 'percent' => (int) $coupon['percent']]);
    }

    public function place(Request $request): Response
    {
        $this->throttle->hit('order', 20, 60);
        $order = $this->orderService->place($request->json(), $this->customerId());
        $this->session->set('new_order', $order['token']);
        return Response::json(['redirect' => url("/pedido/{$order['token']}")], 201);
    }

    /** Confirmación y seguimiento. Se entra con el enlace secreto del pedido. */
    public function order(Request $request, string $token): Response
    {
        $order = $this->orders->byToken($token) ?? throw HttpException::notFound();
        // El agradecimiento se ve una sola vez; después, el mismo enlace muestra el estado.
        $isNew = $this->session->get('new_order') === $token;
        $this->session->forget('new_order');
        return Response::html($this->view->render('shop/order', [
            'title' => "Pedido {$order['number']}",
            'page' => 'order',
            'minimalHeader' => true,
            'noIndex' => true,
            'order' => $order,
            'isNew' => $isNew,
            'customer' => $this->auth->user(),
            'shopData' => $this->shopData->basic(),
        ]));
    }

    private function customerId(): ?int
    {
        $customer = $this->auth->user();
        return $customer ? (int) $customer['id'] : null;
    }

    private function page(string $template, array $data, array $extra = []): Response
    {
        $data['shopData'] = $this->shopData->basic() + $this->shopData->full() + $extra;
        return Response::html($this->view->render($template, $data + ['noIndex' => true]));
    }
}
