<?php
/* Comprueba qué acceso pide cada acción del panel. Uso: php tests/permisos.php */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\Admin\AuthController;
use App\Core\Router;
use App\Services\Permission;

$router = new Router();
(require ROOT . '/src/routes.php')($router);

$expected = [
    'pedidos' => ['GET /admin', 'GET /admin/exportar/excel', 'GET /admin/pedidos/1', 'GET /admin/pedidos/1/fotos', 'GET /admin/fotos/1', 'POST /admin/pedidos/1/avanzar', 'POST /admin/pedidos/1/volver', 'POST /admin/pedidos/1/nota'],
    'pedidos.impresos' => ['POST /admin/pedidos/1/impreso'],
    'pedidos.cobrar' => ['POST /admin/pedidos/1/revisado'],
    'pedidos.cancelar' => ['POST /admin/pedidos/1/cancelar'],
    'consultas' => ['GET /admin/consultas', 'POST /admin/consultas/1/leida'],
    'consultas.borrar' => ['POST /admin/consultas/1/borrar'],
    'productos' => ['GET /admin/productos', 'GET /admin/categorias'],
    'productos.editar' => [
        'GET /admin/productos/nuevo', 'GET /admin/productos/1', 'POST /admin/productos/1', 'POST /admin/productos/1/visible', 'POST /admin/productos/1/borrar',
        'GET /admin/categorias/nueva', 'GET /admin/categorias/1', 'POST /admin/categorias/1', 'POST /admin/categorias/1/borrar',
    ],
    'ventas' => ['GET /admin/ventas'],
    'promociones' => ['GET /admin/lista/cupones', 'GET /admin/lista/cupones/nuevo', 'GET /admin/lista/descuentos/1', 'POST /admin/lista/descuentos/1', 'POST /admin/lista/cupones/1/borrar'],
    'zonas' => ['GET /admin/lista/envios', 'POST /admin/lista/envios/1'],
    'local' => ['GET /admin/contenido/local', 'POST /admin/contenido/local'],
    'condiciones' => ['GET /admin/condiciones', 'POST /admin/condiciones/pedidos', 'POST /admin/condiciones/pedidos/activo'],
    'pagos' => ['GET /admin/pagos', 'POST /admin/pagos/transferencia', 'POST /admin/pagos/efectivo/activo'],
    'paginas' => ['GET /admin/contenido/inicio', 'POST /admin/contenido/envios', 'GET /admin/lista/preguntas', 'POST /admin/lista/preguntas/1'],
    // Solo el superadmin
    '' => [
        'GET /admin/cuentas', 'GET /admin/cuentas/nueva', 'GET /admin/cuentas/1', 'POST /admin/cuentas/1', 'POST /admin/cuentas/1/clave', 'POST /admin/cuentas/1/activo',
        'GET /admin/mercadopago/conectar', 'GET /admin/mercadopago/vuelta', 'POST /admin/mercadopago/desconectar',
        'GET /admin/contenido/otro', 'GET /admin/lista/otra',
    ],
];

$failures = 0;
$fail = static function (string $message) use (&$failures): void {
    echo "MAL: $message\n";
    $failures++;
};
$seen = [];
foreach ($expected as $permission => $routes) {
    foreach ($routes as $route) {
        [[$class, $action], $params] = $router->match(...explode(' ', $route));
        $seen["$class::$action"] = true;
        $actual = Permission::forAction($class, $action, $params)?->value ?? '';
        if ($actual !== $permission) {
            $fail("$route pide «{$actual}» y no «{$permission}»");
        }
    }
}
// Cada ruta del panel tiene que estar en la lista de arriba, salvo el ingreso y la contraseña propia.
preg_match_all('#\'/admin[^\']*\', \[Admin\\\\(\w+)::class, \'(\w+)\'\]#', (string) file_get_contents(ROOT . '/src/routes.php'), $matches, PREG_SET_ORDER);
foreach ($matches as [, $class, $action]) {
    $class = "App\\Controllers\\Admin\\$class";
    if ($class !== AuthController::class && !isset($seen["$class::$action"])) {
        $fail("falta controlar $class::$action");
    }
}
if (Permission::clean(['pedidos.cancelar', 'inventado', 'ventas']) !== [Permission::Sales]) {
    $fail('un acceso que depende de otro no puede quedar suelto');
}
if (Permission::parse(Permission::join(Permission::cases())) !== Permission::cases()) {
    $fail('guardar y leer los accesos no da lo mismo');
}
echo $failures ? "$failures con problemas.\n" : 'Bien: ' . count($matches) . " rutas del panel.\n";
exit($failures ? 1 : 0);
