<?php
declare(strict_types=1);

namespace App\Services;

/** Avisos de pedidos: al cliente por mail y al local. */
final class OrderMailer
{
    public function __construct(private Mailer $mailer, private Settings $settings)
    {
    }

    public function placed(array $order): void
    {
        $this->mailer->send($order['email'], "Recibimos tu pedido {$order['number']}", 'order-placed', [
            'order' => $order,
            'preview' => $this->message($order, OrderStatus::AwaitingPayment),
        ]);
        if ($order['payment_method'] !== MercadoPagoPayments::METHOD) {   // si paga en la web, al local le avisa recién cuando está pago
            $this->tellShop($order);
        }
    }

    /** Se acreditó un pago de Mercado Pago. */
    public function paidOnline(array $order): void
    {
        $this->statusChanged($order, OrderStatus::InProduction);
        $this->tellShop($order);
    }

    /** Un pago que alguien del local tiene que mirar: repetido, devuelto, con el pedido cancelado. */
    public function paymentToReview(array $order, string $text): void
    {
        $this->mailer->send((string) $this->settings->get('notify_email'), "Revisá el pago del pedido {$order['number']}", 'payment-review', ['order' => $order, 'text' => $text]);
    }

    private function tellShop(array $order): void
    {
        $this->mailer->send(
            (string) $this->settings->get('notify_email'),
            "Pedido nuevo {$order['number']}: " . money((int) $order['total']),
            'order-admin',
            ['order' => $order],
            $order['email']
        );
    }

    /** Solo avisa los cambios que le sirven a quien compró. */
    public function statusChanged(array $order, OrderStatus $status): void
    {
        $subject = match ($status) {
            OrderStatus::InProduction => "Recibimos el pago de tu pedido {$order['number']}",
            OrderStatus::Ready => "Tu pedido {$order['number']} está listo para retirar",
            OrderStatus::Shipped => "Tu pedido {$order['number']} está en camino",
            OrderStatus::Delivered => "Entregamos tu pedido {$order['number']}",
            default => null,
        };
        if ($subject !== null) {
            $this->mailer->send($order['email'], $subject, 'order-status', [
                'order' => ['state' => $status] + $order,   // $order puede traer todavía el estado anterior
                'preview' => $this->message($order, $status),
            ]);
        }
    }

    /** Texto para la vista previa del mail y para el botón de WhatsApp del panel. */
    public function message(array $order, OrderStatus $status): string
    {
        $place = $this->settings->fullAddress() . ', ' . lc_first((string) $this->settings->get('hours'));
        $total = money((int) $order['total']);
        return match ($status) {
            OrderStatus::AwaitingPayment => "Tu pedido {$order['number']} está reservado. " . match ($order['payment_method']) {
                'local' => "Lo imprimimos una vez que abones $total en $place.",
                MercadoPagoPayments::METHOD => "Para imprimirlo falta el pago de $total con Mercado Pago.",
                default => "Para imprimirlo falta la transferencia de $total.",
            },
            OrderStatus::InProduction => "Ya estamos imprimiendo tu pedido {$order['number']}. Te avisamos cuando esté listo.",
            OrderStatus::Ready => "Tu pedido {$order['number']} está listo. Podés retirarlo en $place. Traé tu DNI y el número de pedido.",
            OrderStatus::Shipped => "Tu pedido {$order['number']} está en camino a {$order['address']}, {$order['city']}.",
            OrderStatus::Delivered => "Gracias por tu compra. Si algo de tu pedido {$order['number']} no está bien, escribinos.",
            OrderStatus::Cancelled => "Tu pedido {$order['number']} quedó cancelado.",
        };
    }
}
