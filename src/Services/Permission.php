<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\Admin;

/**
 * Accesos que el superadmin le da a cada cuenta admin. Se guardan en admins.permissions, separados por comas.
 * Los que llevan punto dependen del primero: sin «pedidos» no hay «pedidos.cancelar».
 */
enum Permission: string
{
    case Orders = 'pedidos';
    case OrdersPay = 'pedidos.cobrar';
    case OrdersPrinted = 'pedidos.impresos';
    case OrdersCancel = 'pedidos.cancelar';
    case Messages = 'consultas';
    case MessagesDelete = 'consultas.borrar';
    case Products = 'productos';
    case ProductsEdit = 'productos.editar';
    case Sales = 'ventas';
    case Promotions = 'promociones';
    case Zones = 'zonas';
    case Store = 'local';
    case Terms = 'condiciones';
    case Payments = 'pagos';
    case Pages = 'paginas';

    /** Los que vienen marcados en una cuenta nueva. */
    public const DEFAULTS = [self::Orders, self::OrdersPay, self::OrdersPrinted, self::Messages, self::Products];

    /** Acceso que pide cada acción del panel. Null: solo el superadmin, así una pantalla nueva nace cerrada. */
    public static function forAction(string $controller, string $action, array $params = []): ?self
    {
        return match ($controller) {
            Admin\OrderController::class => match ($action) {
                'index', 'export', 'show', 'downloadAll', 'downloadPhoto', 'note' => self::Orders,
                'advance', 'stepBack' => self::Orders,   // para confirmar un pago o deshacerlo, además, OrdersPay (lo controla OrderController)
                'confirmPrinted' => self::OrdersPrinted,
                'paymentReviewed' => self::OrdersPay,
                'cancel' => self::OrdersCancel,
                default => null,
            },
            Admin\MessageController::class => match ($action) {
                'index', 'toggle' => self::Messages,
                'delete' => self::MessagesDelete,
                default => null,
            },
            Admin\ProductController::class, Admin\CategoryController::class => $action === 'index' ? self::Products : self::ProductsEdit,
            Admin\SalesController::class => self::Sales,
            Admin\SaleTermsController::class => self::Terms,
            Admin\PaymentController::class => self::Payments,
            Admin\SettingsController::class => match ($params['group'] ?? '') {
                'local' => self::Store,
                'inicio', 'envios' => self::Pages,
                default => null,
            },
            Admin\ListController::class => match ($params['list'] ?? '') {
                'descuentos', 'cupones' => self::Promotions,
                'envios' => self::Zones,
                'preguntas' => self::Pages,
                default => null,
            },
            default => null,
        };
    }

    public function parent(): ?self
    {
        return str_contains($this->value, '.') ? self::from(strstr($this->value, '.', true)) : null;
    }

    public function label(): string
    {
        return match ($this) {
            self::Orders => 'Pedidos',
            self::OrdersPay => 'Confirmar que llegó el pago',
            self::OrdersPrinted => 'Borrar las fotos ya impresas',
            self::OrdersCancel => 'Cancelar pedidos',
            self::Messages => 'Consultas',
            self::MessagesDelete => 'Borrar consultas',
            self::Products => 'Productos y categorías',
            self::ProductsEdit => 'Crear, cambiar y borrar',
            self::Sales => 'Ventas',
            self::Promotions => 'Descuentos y cupones',
            self::Zones => 'Zonas de envío',
            self::Store => 'Datos del local',
            self::Terms => 'Condiciones de venta',
            self::Payments => 'Métodos de pago',
            self::Pages => 'Páginas de la web',
        };
    }

    public function help(): string
    {
        return match ($this) {
            self::Orders => 'Ver y exportar los pedidos, descargar las fotos, avanzar el estado y dejar notas.',
            self::OrdersCancel => 'También borra las fotos del pedido.',
            self::Messages => 'Leerlas y marcarlas como leídas.',
            self::Products => 'Ver la lista con los precios.',
            self::ProductsEdit => 'Incluye los precios.',
            self::Sales => 'Ver cuánto se vendió.',
            self::Zones => 'Incluye el precio de cada envío.',
            self::Store => 'Nombre, logo, contacto y redes sociales.',
            self::Terms => 'Pausar los pedidos, compra mínima y retiro urgente.',
            self::Payments => 'Incluye el alias y el CBU donde se cobra.',
            self::Pages => 'Inicio, envíos y retiro, y preguntas frecuentes.',
            default => '',
        };
    }

    /** Pantalla con la que arranca quien tiene este acceso. */
    public function path(): string
    {
        return match ($this) {
            self::Orders, self::OrdersPay, self::OrdersPrinted, self::OrdersCancel => '/admin',
            self::Messages, self::MessagesDelete => '/admin/consultas',
            self::Products, self::ProductsEdit => '/admin/productos',
            self::Sales => '/admin/ventas',
            self::Promotions => '/admin/lista/descuentos',
            self::Zones => '/admin/lista/envios',
            self::Store => '/admin/contenido/local',
            self::Terms => '/admin/condiciones',
            self::Payments => '/admin/pagos',
            self::Pages => '/admin/contenido/inicio',
        };
    }

    /**
     * Descarta lo que no existe y lo que quedó sin el acceso del que depende.
     * @param array $values Lo que llega del formulario o de la base.
     * @return self[]
     */
    public static function clean(array $values): array
    {
        return array_values(array_filter(self::cases(), static fn (self $p) => in_array($p->value, $values, true)
            && ($p->parent() === null || in_array($p->parent()->value, $values, true))));
    }

    /** @return self[] */
    public static function parse(string $stored): array
    {
        return self::clean(explode(',', $stored));
    }

    /** @param self[] $permissions */
    public static function join(array $permissions): string
    {
        return implode(',', array_column($permissions, 'value'));
    }
}
