<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\AdminRepository;
use App\Repositories\OrderRepository;
use App\Services\AdminAuth;
use App\Services\Maintenance;
use App\Services\MercadoPagoPayments;
use App\Services\OrderExport;
use App\Services\OrderMailer;
use App\Services\OrderService;
use App\Services\OrderStatus;
use App\Services\Permission;
use App\Services\PhotoStorage;
use App\Services\PhotoZip;

final class OrderController extends AdminController
{
    public function __construct(
        private OrderRepository $orders,
        private OrderService $service,
        private OrderMailer $mailer,
        private PhotoStorage $photos,
        private PhotoZip $zip,
        private Session $session,
        private Maintenance $maintenance,
        private AdminAuth $auth,
        private AdminRepository $admins,
        private MercadoPagoPayments $mercadoPago,
        private OrderExport $export
    ) {
    }

    public function index(Request $request): Response
    {
        $this->maintenance->runDaily();
        $status = $request->query('estado', 'abiertos');
        $text = $request->query('buscar');
        // Al buscar se mira en todos los pedidos, no solo en los abiertos.
        $status = $text !== '' ? 'todos' : $status;
        return $this->page('orders', 'Pedidos', 'pedidos', $this->orders->search($status, $text, (int) $request->query('pag', '1')) + [
            'status' => $status,
            'text' => $text,
            'counts' => $this->orders->countByStatus(),
            'usedBytes' => $this->photos->usedBytes(),
            'toReview' => $this->mercadoPago->ordersToReview(),
        ]);
    }

    /** Baja en Excel o en PDF los pedidos que se están viendo, de todas las páginas. */
    public function export(Request $request, string $format): Response
    {
        $text = $request->query('buscar');
        $status = $text !== '' ? 'todos' : $request->query('estado', 'abiertos');
        $orders = $this->orders->export($status, $text);
        if (!$orders) {
            return $this->back('/admin', 'No hay pedidos para exportar.', 'info');
        }
        $this->session->release();
        set_time_limit(0);
        $label = $text !== '' ? "Pedidos con «{$text}»" : match ($status) {
            'abiertos' => 'Pedidos abiertos',
            'todos' => 'Todos los pedidos',
            default => 'Pedidos, ' . lc_first(OrderStatus::tryFrom($status)?->label() ?? 'todos'),
        };
        [$file, $extension] = match ($format) {
            'excel' => [$this->export->excel($orders), 'xlsx'],
            'pdf' => [$this->export->pdf($orders, $label), 'pdf'],
            default => throw HttpException::notFound(),
        };
        $name = 'Pedidos ' . ($text !== '' ? slugify($text) : (OrderStatus::tryFrom($status) ? slugify(OrderStatus::from($status)->label()) : $status));
        return Response::download($file, "$name " . date('Y-m-d') . ".$extension", deleteAfter: true);
    }

    public function show(Request $request, int $id): Response
    {
        $this->mercadoPago->refresh($this->order($id));
        $order = $this->order($id);
        $isUnpaidOnline = $order['payment_method'] === MercadoPagoPayments::METHOD && $order['state'] === OrderStatus::AwaitingPayment;
        return $this->page('order', "Pedido {$order['number']}", 'pedidos', [
            'order' => $order,
            'paidBy' => $this->admins->name($order['paid_by']),
            'photosByItem' => $this->photos->forOrder($id),
            'whatsappText' => "Hola {$order['first_name']}. " . $this->mailer->message($order, $order['state'])
                . ($isUnpaidOnline ? ' Podés pagarlo acá: ' . absolute_url("/pedido/{$order['token']}") : ''),
            'payStage' => $isUnpaidOnline ? $this->mercadoPago->stage($order) : '',
            'isPaidOnline' => $this->mercadoPago->isPaid($order),
            'reviews' => $this->mercadoPago->reviews($id),
            'receipt' => $this->mercadoPago->receipt($id),
        ]);
    }

    public function advance(Request $request, int $id): Response
    {
        $order = $this->order($id);
        // Si dos personas tocan el botón a la vez, el pedido avanza un solo paso.
        if ($request->input('from') !== $order['status']) {
            return $this->back("/admin/pedidos/$id", 'El pedido ya había cambiado de estado. Revisalo.', 'info');
        }
        if ($order['state'] === OrderStatus::AwaitingPayment && !$this->auth->can(Permission::OrdersPay)) {
            throw new HttpException(403, 'Tu cuenta no tiene permiso para confirmar pagos. Pedíselo al dueño del local.');
        }
        $next = $this->service->advance($order, (int) $this->auth->user()['id']);
        return $this->back("/admin/pedidos/$id", "El pedido pasó a: {$next->label()}.");
    }

    /** Vuelve al paso anterior, para corregir un error. */
    public function stepBack(Request $request, int $id): Response
    {
        $order = $this->order($id);
        if ($request->input('from') !== $order['status']) {
            return $this->back("/admin/pedidos/$id", 'El pedido ya había cambiado de estado. Revisalo.', 'info');
        }
        if ($order['state'] === OrderStatus::InProduction && !$this->auth->can(Permission::OrdersPay)) {
            throw new HttpException(403, 'Tu cuenta no tiene permiso para deshacer pagos. Pedíselo al dueño del local.');
        }
        $notify = $request->input('notify') !== '' && $order['email'] !== '';
        $previous = $this->service->stepBack($order, $this->auth->user(), $notify);
        return $this->back("/admin/pedidos/$id", "El pedido volvió a: {$previous->label()}." . ($notify ? ' Le mandamos la corrección al cliente.' : ''));
    }

    public function confirmPrinted(Request $request, int $id): Response
    {
        $deleted = $this->service->confirmPrinted($this->order($id));
        return $this->back("/admin/pedidos/$id", 'Pedido impreso. ' . ($deleted === 1 ? 'Se borró 1 foto.' : "Se borraron $deleted fotos."));
    }

    public function cancel(Request $request, int $id): Response
    {
        $this->service->cancel($this->order($id));
        return $this->back("/admin/pedidos/$id", 'Cancelaste el pedido y se borraron sus fotos.', 'info');
    }

    public function paymentReviewed(Request $request, int $id): Response
    {
        $this->order($id);
        $this->mercadoPago->markReviewed($id);
        return $this->back("/admin/pedidos/$id", 'Marcaste el pago como resuelto.');
    }

    public function note(Request $request, int $id): Response
    {
        $this->order($id);
        $this->orders->setNote($id, mb_substr($request->input('note'), 0, 2000));
        return $this->back("/admin/pedidos/$id", 'Guardaste la nota.');
    }

    public function downloadAll(Request $request, int $id): Response
    {
        $order = $this->order($id);
        $this->session->release();
        set_time_limit(0);
        return Response::download($this->zip->build($order), "{$order['number']}-{$order['last_name']}.zip", deleteAfter: true);
    }

    public function downloadPhoto(Request $request, int $id): Response
    {
        $photo = $this->photos->find($id) ?? throw HttpException::notFound();
        $file = PhotoStorage::originalPath($photo);
        return is_file($file) ? Response::download($file, $this->zip->fileName($photo)) : throw HttpException::notFound();
    }

    private function order(int $id): array
    {
        return $this->orders->find($id) ?? throw HttpException::notFound();
    }
}
