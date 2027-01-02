<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\OrderRepository;

/**
 * Cobros de pedidos con Mercado Pago. Un pedido puede tener varios intentos (tabla mercadopago_orders).
 * Queda pago solo por lo que responde Mercado Pago al consultarle: no alcanza con que el comprador vuelva a la web.
 */
final class MercadoPagoPayments
{
    public const METHOD = 'mercadopago';
    /** Lo que alguien del local tiene que resolver a mano. %s es el importe. */
    public const REVIEWS = [
        'cancelado' => 'Entró un pago de %s, pero el pedido ya estaba cancelado. Devolvelo desde Mercado Pago.',
        'repetido' => 'Entró un pago de %s, pero el pedido ya estaba pago. Devolvelo desde Mercado Pago.',
        'importe' => 'Entró un pago que no coincide con este pedido. Revisalo en Mercado Pago antes de imprimir.',
        'devuelto' => 'Mercado Pago le devolvió plata de este pedido al cliente. Si no lo vas a entregar, cancelalo.',
        'desconocido' => 'El cliente desconoció el pago de %s. Respondé el reclamo desde tu cuenta de Mercado Pago.',
    ];
    private const IN_PROGRESS = ['processing', 'action_required'];
    private const LINK_LASTS = 23 * 3600;   // Mercado Pago lo vence a las 24
    private const CHECK_EVERY = 4;          // segundos entre una consulta y otra al recargar la página

    public function __construct(
        private Database $db,
        private MercadoPagoApi $api,
        private MercadoPagoAccount $account,
        private OrderRepository $orders,
        private OrderMailer $mailer,
        private Settings $settings
    ) {
    }

    /** Dirección de Mercado Pago para pagar el pedido, o null si ya no hace falta pagarlo ahí. */
    public function checkoutUrl(array $order): ?string
    {
        $id = (int) $order['id'];
        // Dos toques seguidos al botón no pueden abrir dos cobros.
        if (!$this->db->value('SELECT GET_LOCK(?, 15)', ["mercadopago-pedido-$id"])) {
            throw new HttpException(503, 'Mercado Pago está tardando en responder. Probá de nuevo en un minuto.');
        }
        try {
            $last = $this->last($id);
            if ($last) {
                $this->sync($last['id']);
                $last = $this->last($id);
            }
            if (!$this->isPayable($this->orders->find($id)) || in_array($last['status'] ?? '', self::IN_PROGRESS, true)) {
                return null;
            }
            if ($last && $last['status'] === 'created') {
                if (strtotime($last['created_at']) > time() - self::LINK_LASTS) {
                    return $last['checkout_url'];
                }
                $this->cancelRemote($last['id']);
            }
            return $this->create($order);
        } finally {
            $this->db->value('SELECT RELEASE_LOCK(?)', ["mercadopago-pedido-$id"]);
        }
    }

    /** Le pregunta a Mercado Pago cómo sigue el pago de un pedido. No falla: si no responde, queda como estaba. */
    public function refresh(array $order): void
    {
        $last = $this->isPayable($order) && $this->account->isConnected() ? $this->last((int) $order['id']) : null;
        if (!$last || strtotime($last['checked_at']) > time() - self::CHECK_EVERY) {
            return;
        }
        try {
            $this->sync($last['id']);
        } catch (MercadoPagoException $e) {
            error_log($e->getMessage());
        }
    }

    /** Trae el estado de un cobro y lo aplica. Se puede repetir: el mismo aviso dos veces no cambia nada. */
    public function sync(string $id): void
    {
        if ($this->db->value('SELECT 1 FROM mercadopago_orders WHERE id = ?', [$id])) {   // si no es nuestro, se ignora
            $this->apply($id, $this->api->order($this->account->token(), $id));
        }
    }

    /**
     * Anula los cobros abiertos, para que no entre plata de un pedido que se cancela o ya se cobró de otra forma.
     * Devuelve true si resulta que ya lo habían pagado.
     */
    public function close(array $order): bool
    {
        if ($order['payment_method'] !== self::METHOD || !$this->account->isConnected()) {
            return false;
        }
        $open = $this->db->all("SELECT id FROM mercadopago_orders WHERE order_id = ? AND status IN ('created', 'processing', 'action_required')", [$order['id']]);
        foreach ($open as $row) {
            $this->cancelRemote($row['id']);
        }
        return $this->isPaid($order);
    }

    /** ¿Lo dio por pagado Mercado Pago, y no alguien del local? */
    public function isPaid(array $order): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM mercadopago_orders WHERE order_id = ? AND is_applied = 1', [$order['id']]);
    }

    /** Le pregunta a Mercado Pago por los cobros abiertos. False si pagó, si se está procesando o si no se pudo saber. */
    public function isSurelyUnpaid(array $order): bool
    {
        $open = "SELECT id FROM mercadopago_orders WHERE order_id = ? AND status IN ('created', 'processing', 'action_required')";
        foreach ($this->db->all($open, [$order['id']]) as $row) {
            if (!$this->account->isConnected()) {
                return false;
            }
            try {
                $this->sync($row['id']);
            } catch (MercadoPagoException $e) {
                error_log($e->getMessage());
                return false;
            }
        }
        $status = $this->last((int) $order['id'])['status'] ?? '';
        return $this->isPayable($this->orders->find((int) $order['id'])) && !in_array($status, self::IN_PROGRESS, true) && !$this->reviews((int) $order['id']);
    }

    /** Antes de desconectar la cuenta: después ya no se podría saber si alguien pagó. */
    public function closeAll(): void
    {
        if (!$this->account->isConnected()) {
            return;
        }
        foreach ($this->db->all("SELECT id FROM mercadopago_orders WHERE status = 'created' AND created_at > NOW() - INTERVAL 1 DAY") as $row) {
            $this->cancelRemote($row['id']);
        }
    }

    /** Repaso diario, por si se perdió algún aviso. */
    public function syncOpen(): void
    {
        if (!$this->account->isConnected()) {
            return;
        }
        $this->account->renewIfNeeded();
        $open = $this->db->all("SELECT id FROM mercadopago_orders WHERE status IN ('created', 'processing', 'action_required')
            AND created_at > NOW() - INTERVAL 10 DAY ORDER BY checked_at LIMIT 10");
        foreach ($open as $row) {
            try {
                $this->sync($row['id']);
            } catch (MercadoPagoException $e) {
                error_log($e->getMessage());
                if ($e->status === 0) {
                    return;   // no responde: no se espera por los demás
                }
            }
        }
    }

    /** Cómo está el pago, para la página del pedido: 'pagar', 'rechazado', 'revision' o 'sin-conexion'. */
    public function stage(array $order): string
    {
        $status = $this->last((int) $order['id'])['status'] ?? '';
        return match (true) {
            in_array($status, self::IN_PROGRESS, true) => 'revision',
            !$this->account->isConnected() => 'sin-conexion',
            $status === 'failed' => 'rechazado',
            default => 'pagar',
        };
    }

    /**
     * Datos para el comprobante del pedido, o null si no se cobró por Mercado Pago.
     * @return array{status: string, method: string, amount: int, paid: float, operation: string}|null
     */
    public function receipt(int $orderId): ?array
    {
        $find = fn (): ?array => $this->db->one('SELECT * FROM mercadopago_orders WHERE order_id = ? AND is_applied = 1 LIMIT 1', [$orderId]);
        $row = $find();
        if ($row && $row['payment'] === null && $this->account->isConnected()) {   // se cobró antes de que se guardaran estos datos
            try {
                $this->sync($row['id']);
                $row = $find();
            } catch (MercadoPagoException $e) {
                error_log($e->getMessage());
            }
        }
        $payment = $row ? json_decode((string) $row['payment'], true) : null;
        return $payment ? [
            'status' => self::statusLabel($row['status'], $row['status_detail']),
            'method' => self::methodLabel($payment),
            'amount' => (int) $row['amount'],
            'paid' => (float) $payment['paid'],
            'operation' => $payment['operation'],
        ] : null;
    }

    /** Lo que se guarda de un pago. Mercado Pago no informa los números de la tarjeta ni el titular. */
    public static function paymentDetails(array $remote): ?array
    {
        $done = array_filter(
            (array) ($remote['transactions']['payments'] ?? []),
            static fn ($payment) => in_array($payment['status'] ?? '', ['processed', 'refunded', 'charged_back'], true)
        );
        $payment = end($done);   // los anteriores son intentos rechazados
        return $payment ? [
            'operation' => (string) (($payment['reference_id'] ?? '') ?: ($payment['id'] ?? '')),
            'paid' => (string) ($payment['paid_amount'] ?? $payment['amount'] ?? '0'),
            'method' => (string) ($payment['payment_method']['id'] ?? ''),
            'type' => (string) ($payment['payment_method']['type'] ?? ''),
            'installments' => (int) ($payment['payment_method']['installments'] ?? 1),
        ] : null;
    }

    public static function methodLabel(array $payment): string
    {
        if ($payment['type'] === 'account_money') {
            return 'Dinero en cuenta';
        }
        $brand = (string) preg_replace('/^deb(?=visa|master|cabal)/', '', $payment['method']);
        $brand = ['master' => 'Mastercard', 'amex' => 'American Express', '' => 'Mercado Pago'][$brand] ?? ucfirst(str_replace('_', ' ', $brand));
        $type = ['credit_card' => ' crédito', 'debit_card' => ' débito', 'prepaid_card' => ' prepaga'][$payment['type']] ?? '';
        return $brand . $type . ($payment['type'] === 'credit_card' ? ', ' . plural(max(1, $payment['installments']), 'cuota', 'cuotas') : '');
    }

    private static function statusLabel(string $status, string $detail): string
    {
        return match (true) {
            $status === 'charged_back' => 'Desconocido por el cliente',
            $status === 'refunded' => 'Devuelto',
            $detail === 'partially_refunded' => 'Devuelto en parte',
            default => 'Acreditado',
        };
    }

    /** @return string[] Avisos sin resolver de un pedido. */
    public function reviews(int $orderId): array
    {
        $rows = $this->db->all("SELECT review, amount FROM mercadopago_orders WHERE order_id = ? AND review <> '' AND reviewed_at IS NULL", [$orderId]);
        return array_map(static fn ($row) => sprintf(self::REVIEWS[$row['review']], money((int) $row['amount'])), $rows);
    }

    /** @return array<int, string> Pedidos con avisos sin resolver: id => número. */
    public function ordersToReview(): array
    {
        $ids = array_column($this->db->all("SELECT DISTINCT order_id FROM mercadopago_orders WHERE review <> '' AND reviewed_at IS NULL ORDER BY order_id"), 'order_id');
        return array_combine($ids, array_map(static fn ($id) => OrderRepository::number((int) $id), $ids));
    }

    public function markReviewed(int $orderId): void
    {
        $this->db->run("UPDATE mercadopago_orders SET reviewed_at = NOW() WHERE order_id = ? AND review <> '' AND reviewed_at IS NULL", [$orderId]);
    }

    /** Qué significa la respuesta de Mercado Pago: 'pago', 'importe' (no coincide), 'devuelto', 'desconocido' o 'abierto'. */
    public static function outcome(array $remote, int $amount, string $reference, string $sellerId): string
    {
        $status = (string) ($remote['status'] ?? '');
        $detail = (string) ($remote['status_detail'] ?? '');
        if ($status === 'charged_back') {
            return 'desconocido';
        }
        if ($status === 'refunded' || $detail === 'partially_refunded') {
            return 'devuelto';
        }
        if ($status !== 'processed' || $detail !== 'accredited') {
            return 'abierto';
        }
        $matches = is_numeric($remote['total_amount'] ?? null) && (int) round($remote['total_amount'] * 100) === $amount * 100
            && ($remote['currency'] ?? 'ARS') === 'ARS'
            && ($remote['external_reference'] ?? '') === $reference
            && (string) ($remote['user_id'] ?? $sellerId) === $sellerId;
        return $matches ? 'pago' : 'importe';
    }

    private function create(array $order): string
    {
        $id = (int) $order['id'];
        $shop = (string) $this->settings->get('name');
        $total = $order['total'] . '.00';
        $body = [
            'type' => 'online',
            'processing_mode' => 'manual',
            'total_amount' => $total,
            'external_reference' => $order['number'],
            'expiration_time' => 'P1D',
            'payer' => ['email' => $this->api->payerEmail($order['email']), 'first_name' => $order['first_name'], 'last_name' => $order['last_name']],
            // Un solo renglón: con descuentos, la suma de los productos no da el total.
            'items' => [['title' => "Pedido {$order['number']}, $shop", 'quantity' => 1, 'unit_price' => $total]],
            'config' => [
                'statement_descriptor' => mb_strtoupper(mb_substr(str_replace('-', ' ', slugify($shop)), 0, 22)),
                'payment_method' => ['not_allowed_types' => ['ticket']],   // Rapipago y Pago Fácil tardan hasta dos días hábiles
            ],
        ];
        $back = absolute_url("/pedido/{$order['token']}");
        if (str_starts_with($back, 'https://')) {   // en local no hay https: se vuelve a mano
            $body['config']['online'] = ['success_url' => $back, 'pending_url' => $back, 'failure_url' => $back, 'auto_return' => 'approved'];
        }
        $attempt = 1 + (int) $this->db->value('SELECT COUNT(*) FROM mercadopago_orders WHERE order_id = ?', [$id]);
        $key = hash('sha256', "{$order['token']}|$attempt|" . $this->account->userId());
        $token = $this->account->token();
        try {
            $remote = $this->api->createOrder($token, $body, $key);
        } catch (MercadoPagoException $e) {
            if ($e->status !== 409) {
                throw $e;
            }
            $remote = $this->api->createOrder($token, $body, bin2hex(random_bytes(16)));   // la clave quedó tomada por un intento a medias
        }
        $url = (string) ($remote['checkout_url'] ?? '');
        if (empty($remote['id']) || !MercadoPagoApi::isCheckoutUrl($url)) {
            throw new MercadoPagoException(200, 'Mercado Pago no mandó la dirección para pagar.');
        }
        $this->db->insert('mercadopago_orders', [
            'id' => $remote['id'],
            'order_id' => $id,
            'attempt' => $attempt,
            'amount' => (int) $order['total'],
            'status' => (string) ($remote['status'] ?? 'created'),
            'checkout_url' => $url,
            'created_at' => date('Y-m-d H:i:s'),
            'checked_at' => date('Y-m-d H:i:s'),
        ]);
        return $url;
    }

    private function apply(string $id, array $remote): void
    {
        $notify = $this->db->transaction(function () use ($id, $remote): ?array {
            $row = $this->db->one('SELECT * FROM mercadopago_orders WHERE id = ? FOR UPDATE', [$id]);
            $orderId = (int) $row['order_id'];
            $outcome = self::outcome($remote, (int) $row['amount'], OrderRepository::number($orderId), $this->account->userId());
            $change = [
                'status' => mb_substr((string) ($remote['status'] ?? $row['status']), 0, 30),
                'status_detail' => mb_substr((string) ($remote['status_detail'] ?? ''), 0, 60),
                'checked_at' => date('Y-m-d H:i:s'),
            ];
            if ($payment = self::paymentDetails($remote)) {
                $change['payment'] = json_encode($payment);
            }
            $review = '';
            if ($outcome === 'pago' && !$row['is_applied'] && $row['review'] === '') {
                if ($this->orders->markPaidOnline($orderId)) {
                    $change['is_applied'] = 1;
                } else {
                    $review = $this->orders->find($orderId)['state'] === OrderStatus::Cancelled ? 'cancelado' : 'repetido';
                }
            } elseif ($outcome === 'importe') {
                $review = 'importe';
            } elseif ($outcome === 'devuelto' && !$row['is_applied']) {
                $change['reviewed_at'] = $row['reviewed_at'] ?? date('Y-m-d H:i:s');   // devolvieron un pago de más: resuelto
            } elseif ($outcome === 'devuelto' || $outcome === 'desconocido') {
                $review = $outcome;
            }
            $isNewReview = $review !== '' && $review !== $row['review'];
            if ($isNewReview) {
                $change += ['review' => $review, 'reviewed_at' => null];
            }
            $set = implode(', ', array_map(static fn ($column) => "$column = ?", array_keys($change)));
            $this->db->run("UPDATE mercadopago_orders SET $set WHERE id = ?", [...array_values($change), $id]);
            return match (true) {
                isset($change['is_applied']) => ['paid', $orderId, ''],
                $isNewReview => ['review', $orderId, sprintf(self::REVIEWS[$review], money((int) $row['amount']))],
                default => null,
            };
        });
        if ($notify) {
            [$event, $orderId, $text] = $notify;
            $order = $this->orders->find($orderId);
            $event === 'paid' ? $this->mailer->paidOnline($order) : $this->mailer->paymentToReview($order, $text);
        }
    }

    /** Si no se puede anular es porque lo están pagando, ya se pagó o venció: se mira cómo quedó. */
    private function cancelRemote(string $id): void
    {
        try {
            $this->api->cancelOrder($this->account->token(), $id);
        } catch (MercadoPagoException $e) {
            error_log($e->getMessage());
        }
        try {
            $this->sync($id);
        } catch (MercadoPagoException $e) {
            error_log($e->getMessage());
        }
    }

    private function last(int $orderId): ?array
    {
        return $this->db->one('SELECT * FROM mercadopago_orders WHERE order_id = ? ORDER BY attempt DESC LIMIT 1', [$orderId]);
    }

    private function isPayable(array $order): bool
    {
        return $order['payment_method'] === self::METHOD && $order['state'] === OrderStatus::AwaitingPayment;
    }
}
