<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Validator;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\SalesRepository;

/** Convierte un carrito en un pedido. No confía en ningún precio que mande el navegador. */
final class OrderService
{
    public const PAPERS = ['lustre' => 'Lustre', 'brillo' => 'Brillo'];
    public const BORDERS = ['sin' => 'Sin borde', 'con' => 'Con borde blanco'];
    public const MAX_NOTE = 100;
    private const MAX_COPIES = 999;
    private const MAX_LINES = 50;
    private const MAX_PHOTOS = 1000;

    public function __construct(
        private Database $db,
        private Settings $settings,
        private ProductRepository $products,
        private SalesRepository $sales,
        private OrderRepository $orders,
        private PhotoStorage $photos,
        private PaymentMethods $payments,
        private OrderMailer $mailer,
        private DesignModels $designs,
        private MercadoPagoPayments $mercadoPago
    ) {
    }

    /** @param array $input Lo que manda pago.js: items, delivery, coupon, buyer, payment y total. */
    public function place(array $input, ?int $customerId): array
    {
        if (!$this->settings->get('store_open')) {
            throw new HttpException(409, 'En este momento no estamos recibiendo pedidos por la web.');
        }
        $delivery = $this->delivery((array) ($input['delivery'] ?? []));
        $payment = is_string($input['payment'] ?? null) ? $input['payment'] : '';
        $buyer = $this->buyer((array) ($input['buyer'] ?? []), $delivery);
        if (!$this->payments->isAllowed($payment, $delivery['is_pickup'])) {
            throw new HttpException(422, 'Elegí una forma de pago.');
        }

        $lines = $this->lines((array) ($input['items'] ?? []));
        $couponCode = is_string($input['coupon'] ?? null) ? $input['coupon'] : '';
        $coupon = $this->sales->coupon($couponCode);
        if ($couponCode !== '' && !$coupon) {
            throw new HttpException(409, 'El cupón ya no está vigente. Volvé al carrito para quitarlo.');
        }
        $price = PriceCalculator::calculate(
            $lines,
            $this->sales->volumeDiscounts(),
            (int) $this->settings->get('min_order'),
            (int) ($coupon['percent'] ?? 0),
            $delivery['cost'],
            $delivery['is_urgent'] ? (int) $this->settings->get('urgent_price') : 0
        );
        // Si cambió un precio mientras compraba, se avisa antes de cobrar otra cosa.
        if ($price['total'] !== (int) ($input['total'] ?? -1)) {
            throw new HttpException(409, 'Algún precio cambió mientras armabas el pedido. Recargá la página para ver el total actualizado.', ['reload' => true]);
        }

        $order = $buyer + [
            'token' => bin2hex(random_bytes(16)),
            'customer_id' => $customerId,
            'status' => OrderStatus::AwaitingPayment->value,
            'payment_method' => $payment,
            'is_pickup' => $delivery['is_pickup'],
            'shipping_name' => $delivery['name'],
            'is_urgent' => $delivery['is_urgent'],
            'ready_hours' => max([0, ...array_column($lines, 'readyHours')]),
            'subtotal' => $price['subtotal'],
            'volume_discount' => $price['volumeDiscount'],
            'coupon_code' => $coupon['code'] ?? '',
            'coupon_discount' => $price['couponDiscount'],
            'minimum_adjustment' => $price['minimumAdjustment'],
            'shipping_cost' => $price['shipping'],
            'urgent_cost' => $price['urgent'],
            'payment_fee' => $price['fee'],
            'total' => $price['total'],
            'internal_note' => '',
        ];
        $order = $this->orders->find($this->save($order, $price['lines']));
        $this->mailer->placed($order);
        return $order;
    }

    /** Pasa al estado que sigue y le avisa al cliente cuando corresponde. */
    public function advance(array $order, int $adminId): OrderStatus
    {
        $next = $order['state']->next((bool) $order['is_pickup']) ?? throw new HttpException(409, 'El pedido ya está terminado.');
        $this->closeOnlinePayment($order);
        $this->db->transaction(function () use ($order, $next, $adminId) {
            $this->orders->setStatus((int) $order['id'], $next);
            if ($next === OrderStatus::InProduction) {   // se imprime recién cuando está pago
                $this->orders->markPaid((int) $order['id'], $adminId);
            }
        });
        $this->mailer->statusChanged($order, $next);
        return $next;
    }

    /** Vuelve al paso anterior, para corregir un error. Queda anotado quién lo hizo. */
    public function stepBack(array $order, array $admin, bool $notify): OrderStatus
    {
        $previous = $order['state']->previous((bool) $order['is_pickup']) ?? throw new HttpException(409, 'Este pedido no se puede volver atrás.');
        if ($previous === OrderStatus::AwaitingPayment && $this->mercadoPago->isPaid($order)) {
            throw new HttpException(409, 'El pago lo confirmó Mercado Pago: no se puede deshacer.');
        }
        $this->db->transaction(function () use ($order, $previous, $admin) {
            $id = (int) $order['id'];
            $this->orders->setStatus($id, $previous);
            if ($previous === OrderStatus::AwaitingPayment) {
                $this->orders->markUnpaid($id);
            }
            $line = date('d/m/Y H:i') . ": {$admin['name']} lo volvió de «{$order['state']->label()}» a «{$previous->label()}».";
            $this->orders->setNote($id, ltrim("{$order['internal_note']}\n$line"));
        });
        if ($notify) {
            $this->mailer->corrected($order, $previous);
        }
        return $previous;
    }

    /** El local confirma que ya imprimió: se borran las fotos y no se pueden recuperar. */
    public function confirmPrinted(array $order): int
    {
        if ($order['state'] === OrderStatus::AwaitingPayment) {
            throw new HttpException(409, 'Primero confirmá que llegó el pago.');
        }
        $deleted = $this->photos->deleteForOrder((int) $order['id']);
        $this->orders->markPrinted((int) $order['id']);
        return $deleted;
    }

    public function cancel(array $order): void
    {
        if (!$order['state']->isOpen()) {
            throw new HttpException(409, 'El pedido ya está terminado.');
        }
        $this->closeOnlinePayment($order);
        $this->orders->setStatus((int) $order['id'], OrderStatus::Cancelled);
        $this->photos->deleteForOrder((int) $order['id']);
    }

    /** Si se cancela o se cobra de otra forma, el enlace de Mercado Pago deja de servir. */
    private function closeOnlinePayment(array $order): void
    {
        if ($order['state'] === OrderStatus::AwaitingPayment && $this->mercadoPago->close($order)) {
            throw new HttpException(409, 'El cliente acaba de pagarlo con Mercado Pago. Volvé al pedido para ver cómo quedó.');
        }
    }

    private function save(array $order, array $lines): int
    {
        return $this->db->transaction(function () use ($order, $lines) {
            $created = $this->orders->create($order, array_map(static fn ($line) => [
                'product_id' => $line['product'],
                'name' => $line['name'],
                'details' => $line['details'],
                'image' => $line['image'],
                'quantity' => $line['qty'],
                'unit_price' => $line['unit'],
                'discount' => $line['discount'],
                'total' => $line['total'],
            ], $lines));
            foreach ($lines as $i => $line) {
                foreach ($line['photos'] as $token => $copies) {
                    $this->photos->claim($token, $created['itemIds'][$i], $copies);
                }
            }
            return $created['id'];
        });
    }

    private function delivery(array $input): array
    {
        $zoneId = (string) ($input['zone'] ?? '');
        if ($zoneId === 'retiro') {
            return [
                'is_pickup' => true,
                'name' => 'Retiro en sucursal',
                'cost' => 0,
                'zip' => '',
                'is_urgent' => !empty($input['urgent']) && $this->settings->get('urgent_enabled'),
            ];
        }
        $zip = (string) ($input['zip'] ?? '');
        $zone = $this->sales->shippingZone((int) $zoneId, $zip)
            ?? throw new HttpException(422, 'Volvé al carrito y elegí cómo recibir tu pedido.');
        return ['is_pickup' => false, 'name' => $zone['name'], 'cost' => (int) $zone['price'], 'zip' => $zip, 'is_urgent' => false];
    }

    private function buyer(array $input, array $delivery): array
    {
        $text = static fn (string $key, int $max): string
            => mb_substr(trim(is_string($input[$key] ?? null) ? $input[$key] : ''), 0, $max);
        $buyer = [
            'first_name' => $text('first_name', 80),
            'last_name' => $text('last_name', 80),
            'dni' => str_replace('.', '', $text('dni', 12)),
            'phone' => $text('phone', 40),
            'email' => mb_strtolower($text('email', 190)),
        ];
        $validator = (new Validator())
            ->check('first_name', $buyer['first_name'] !== '', 'Escribí tu nombre.')
            ->check('last_name', $buyer['last_name'] !== '', 'Escribí tu apellido.')
            ->check('dni', Validator::isDni($buyer['dni']), 'Revisá el DNI.')
            ->check('phone', Validator::isPhone($buyer['phone']), 'Revisá el teléfono.')
            ->check('email', Validator::isEmail($buyer['email']), $buyer['email'] === '' ? 'Escribí tu correo.' : 'Revisá el correo.');

        if (!$delivery['is_pickup']) {
            $buyer += [
                'address' => $text('address', 190),
                'city' => $text('city', 120),
                'province' => $text('province', 60),
                'zip' => $delivery['zip'],
            ];
            $validator
                ->check('address', $buyer['address'] !== '', 'Escribí la calle y el número.')
                ->check('city', $buyer['city'] !== '', 'Escribí la localidad.')
                ->check('province', $buyer['province'] !== '', 'Elegí la provincia.');
        }
        if ($validator->fails()) {
            throw new HttpException(422, implode(' ', $validator->errors()), ['fields' => $validator->errors()]);
        }
        return $buyer;
    }

    /** Arma los renglones con los precios de la base y controla que estén las fotos. */
    private function lines(array $items): array
    {
        if (!$items || count($items) > self::MAX_LINES) {
            throw new HttpException(422, 'Tu carrito está vacío o tiene demasiados productos.');
        }
        $lines = array_map($this->line(...), array_values($items));
        $tokens = array_merge(...array_map(static fn ($line) => array_map('strval', array_keys($line['photos'])), $lines));
        if (count($tokens) > self::MAX_PHOTOS) {
            throw new HttpException(422, 'Son demasiadas fotos para un solo pedido. Dividilo en dos.');
        }
        $missing = count(array_unique($tokens)) - count($this->photos->loose($tokens));
        if ($missing > 0 || count($tokens) !== count(array_unique($tokens))) {
            throw new HttpException(409, 'Algunas fotos de tu carrito vencieron. Volvé al carrito y subilas de nuevo.');
        }
        return $lines;
    }

    private function line(mixed $item): array
    {
        $item = (array) $item;
        $product = $this->products->activeBySlug((string) ($item['slug'] ?? ''))
            ?? throw new HttpException(409, 'Un producto de tu carrito ya no está a la venta. Volvé al carrito para quitarlo.');

        $photos = [];
        foreach ((array) ($item['photos'] ?? []) as $photo) {
            $token = (string) ($photo['token'] ?? '');
            if (isset($photos[$token])) {
                throw new HttpException(422, 'Hay una foto repetida en el pedido.');
            }
            $photos[$token] = $this->quantity($photo['qty'] ?? 0);
        }
        $option = $this->option($product, (string) ($item['option'] ?? ''));
        $design = $this->design($product, $item);
        [$qty, $photos] = $design
            ? $this->countDesigned($product, $photos, $item['qty'] ?? 0, $design['isByStore'])
            : $this->countUnits($product, $photos, $item['qty'] ?? 0);

        return [
            'product' => (int) $product['id'],
            'group' => $product['id'] . '|' . ($product['kind'] === 'print' ? (string) ($item['paper'] ?? '') : ($option['label'] ?? '')),
            'name' => $product['title'],
            'details' => $product['kind'] === 'print' ? $this->printDetails($product, $item) : $this->itemDetails($product, $option, $item, $design['name'] ?? ''),
            'image' => $product['image'],
            'unit' => (int) ($option['price'] ?? $product['price']),
            'qty' => $qty,
            'hasVolumeDiscount' => (bool) $product['has_volume_discount'],
            'skipsMinimum' => (bool) $product['skips_minimum'],
            'readyHours' => (int) $product['ready_hours'],
            'photos' => $photos,
        ];
    }

    /** @return array{0: int, 1: array<string, int>} Unidades a cobrar y copias de cada foto. */
    private function countUnits(array $product, array $photos, mixed $requested): array
    {
        if ($product['photo_mode'] === 'each') {
            if (!$photos) {
                throw new HttpException(422, "Faltan las fotos de {$product['title']}.");
            }
            $copies = array_sum($photos);
            if ($copies % $product['pack_size'] !== 0) {
                throw new HttpException(422, "{$product['title']} se vende de a {$product['pack_size']} copias. Volvé al carrito y ajustá la cantidad.");
            }
            return [$copies, $photos];
        }
        $qty = $this->quantity($requested);
        if ($product['photo_mode'] === 'fixed') {
            if (count($photos) !== (int) $product['photos_per_unit']) {
                throw new HttpException(422, "{$product['title']} lleva {$product['photos_per_unit']} fotos.");
            }
            return [$qty, array_map(static fn () => $qty, $photos)];
        }
        return [$qty, []];
    }

    /** El diseño que eligió el cliente, o null si el producto no se diseña en la web. */
    private function design(array $product, array $item): ?array
    {
        $model = is_string($item['model'] ?? null) ? $item['model'] : '';
        $isByStore = $model === DesignModels::BY_STORE;
        $name = $isByStore ? 'a cargo del local' : $this->designs->name($product['slug'], $model);
        $hasDesigns = $this->designs->for($product['slug']) !== null;
        if ($hasDesigns ? $name === null : $model !== '') {
            throw new HttpException(409, "Cambiaron los diseños de {$product['title']}. Volvé al carrito y agregala de nuevo.");
        }
        return $hasDesigns ? ['name' => $name, 'isByStore' => $isByStore] : null;
    }

    /** La primera foto es el diseño para imprimir. La segunda es la original, que acompaña y no se imprime: va con 0 copias. */
    private function countDesigned(array $product, array $photos, mixed $requested, bool $isByStore): array
    {
        if (count($photos) !== ($isByStore ? 1 : 2)) {
            throw new HttpException(422, "Falta la foto o el diseño de {$product['title']}. Volvé al carrito y editala.");
        }
        $qty = $this->quantity($requested);
        $tokens = array_keys($photos);
        return [$qty, $isByStore ? [$tokens[0] => $qty] : [$tokens[0] => $qty, $tokens[1] => 0]];
    }

    private function quantity(mixed $value): int
    {
        if (!is_int($value) || $value < 1 || $value > self::MAX_COPIES) {
            throw new HttpException(422, 'Revisá las cantidades de tu carrito.');
        }
        return $value;
    }

    private function option(array $product, string $label): ?array
    {
        if (!$product['options']) {
            return null;
        }
        foreach ($product['options'] as $option) {
            if ($option['label'] === $label) {
                return $option;
            }
        }
        throw new HttpException(409, "La opción elegida de {$product['title']} ya no está disponible. Volvé al carrito para cambiarla.");
    }

    /** La opción elegida, el diseño y, si el producto lo pide, el texto que escribió el cliente. */
    private function itemDetails(array $product, ?array $option, array $item, string $design): string
    {
        $note = is_string($item['note'] ?? null) && $product['note_label'] !== '' ? $item['note'] : '';
        $note = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $note)), 0, self::MAX_NOTE);
        return implode(', ', array_filter([$option['label'] ?? '', $design !== '' ? "diseño $design" : '', $note !== '' ? "con el texto “{$note}”" : ''], static fn ($part) => $part !== ''));
    }

    private function printDetails(array $product, array $item): string
    {
        $paper = (string) ($item['paper'] ?? '');
        $border = (string) ($item['border'] ?? '');
        if (!isset(self::PAPERS[$paper], self::BORDERS[$border]) || ($product['is_lustre_only'] && $paper !== 'lustre')) {
            throw new HttpException(422, "Revisá el papel y el borde de {$product['title']}.");
        }
        return self::PAPERS[$paper] . ', ' . ($product['window_width_cm'] > 0 ? 'con marco blanco' : lc_first(self::BORDERS[$border]));
    }
}
