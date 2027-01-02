<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\Admin;
use App\Controllers\CheckoutController;
use App\Controllers\ContactController;
use App\Controllers\MercadoPagoController;
use App\Controllers\PhotoController;
use App\Controllers\ReviewController;
use App\Controllers\ShopController;
use App\Core\Router;

return static function (Router $r): void {
    // Tienda
    $r->get('/', [ShopController::class, 'home']);
    $r->get('/categoria/{slug}', [ShopController::class, 'category']);
    $r->get('/revelar', [ShopController::class, 'prints']);
    $r->get('/revelar/{slug}', [ShopController::class, 'prints']);
    $r->get('/producto/{slug}', [ShopController::class, 'product']);
    $r->get('/envios', [ShopController::class, 'shipping']);
    $r->get('/ayuda', [ShopController::class, 'help']);
    $r->get('/contacto', [ContactController::class, 'show']);

    // Compra
    $r->get('/carrito', [CheckoutController::class, 'cart']);
    $r->get('/datos', [CheckoutController::class, 'buyer']);
    $r->get('/pago', [CheckoutController::class, 'payment']);
    $r->get('/pedido/{token}', [CheckoutController::class, 'order']);

    $r->get('/pedido/{token}/pagar', [MercadoPagoController::class, 'pay']);
    $r->post('/avisos/mercadopago', [MercadoPagoController::class, 'webhook']);   // lo llama Mercado Pago

    // Lo que llama el JavaScript de la tienda
    $r->post('/api/fotos', [PhotoController::class, 'upload']);
    $r->post('/api/fotos/vigentes', [PhotoController::class, 'available']);
    $r->get('/foto/{token}', [PhotoController::class, 'thumb']);
    $r->get('/foto/{token}/original', [PhotoController::class, 'original']);
    $r->post('/api/cupon', [CheckoutController::class, 'coupon']);
    $r->post('/api/pedidos', [CheckoutController::class, 'place']);
    $r->get('/api/resenas', [ReviewController::class, 'index']);
    $r->post('/api/consultas', [ContactController::class, 'send']);

    // Cuenta del cliente
    $r->get('/ingresar', [AccountController::class, 'loginForm']);
    $r->post('/ingresar', [AccountController::class, 'login']);
    $r->get('/registro', [AccountController::class, 'registerForm']);
    $r->post('/registro', [AccountController::class, 'register']);
    $r->get('/recuperar', [AccountController::class, 'forgotForm']);
    $r->post('/recuperar', [AccountController::class, 'forgot']);
    $r->get('/recuperar/{token}', [AccountController::class, 'resetForm']);
    $r->post('/recuperar/{token}', [AccountController::class, 'reset']);
    $r->get('/cuenta', [AccountController::class, 'show']);
    $r->post('/cuenta', [AccountController::class, 'update']);
    $r->post('/salir', [AccountController::class, 'logout']);

    // Panel. Todo /admin pide ingreso, salvo ingresar y recuperar la contraseña (ver Kernel).
    $r->get('/admin/ingresar', [Admin\AuthController::class, 'form']);
    $r->post('/admin/ingresar', [Admin\AuthController::class, 'login']);
    $r->get('/admin/recuperar', [Admin\AuthController::class, 'forgotForm']);
    $r->post('/admin/recuperar', [Admin\AuthController::class, 'forgot']);
    $r->get('/admin/recuperar/{token}', [Admin\AuthController::class, 'resetForm']);
    $r->post('/admin/recuperar/{token}', [Admin\AuthController::class, 'reset']);
    $r->post('/admin/salir', [Admin\AuthController::class, 'logout']);
    $r->get('/admin/clave', [Admin\AuthController::class, 'passwordForm']);
    $r->post('/admin/clave', [Admin\AuthController::class, 'changePassword']);

    $r->get('/admin', [Admin\OrderController::class, 'index']);
    $r->get('/admin/exportar/{format}', [Admin\OrderController::class, 'export']);
    $r->get('/admin/pedidos/{id}', [Admin\OrderController::class, 'show']);
    $r->get('/admin/pedidos/{id}/fotos', [Admin\OrderController::class, 'downloadAll']);
    $r->get('/admin/fotos/{id}', [Admin\OrderController::class, 'downloadPhoto']);
    $r->post('/admin/pedidos/{id}/avanzar', [Admin\OrderController::class, 'advance']);
    $r->post('/admin/pedidos/{id}/volver', [Admin\OrderController::class, 'stepBack']);
    $r->post('/admin/pedidos/{id}/impreso', [Admin\OrderController::class, 'confirmPrinted']);
    $r->post('/admin/pedidos/{id}/cancelar', [Admin\OrderController::class, 'cancel']);
    $r->post('/admin/pedidos/{id}/revisado', [Admin\OrderController::class, 'paymentReviewed']);
    $r->post('/admin/pedidos/{id}/nota', [Admin\OrderController::class, 'note']);

    $r->get('/admin/ventas', [Admin\SalesController::class, 'index']);

    $r->get('/admin/productos', [Admin\ProductController::class, 'index']);
    $r->get('/admin/productos/nuevo', [Admin\ProductController::class, 'create']);
    $r->get('/admin/productos/{id}', [Admin\ProductController::class, 'edit']);
    $r->post('/admin/productos/{id}', [Admin\ProductController::class, 'save']);
    $r->post('/admin/productos/{id}/visible', [Admin\ProductController::class, 'toggle']);
    $r->post('/admin/productos/{id}/borrar', [Admin\ProductController::class, 'delete']);

    $r->get('/admin/categorias', [Admin\CategoryController::class, 'index']);
    $r->get('/admin/categorias/nueva', [Admin\CategoryController::class, 'create']);
    $r->get('/admin/categorias/{id}', [Admin\CategoryController::class, 'edit']);
    $r->post('/admin/categorias/{id}', [Admin\CategoryController::class, 'save']);
    $r->post('/admin/categorias/{id}/borrar', [Admin\CategoryController::class, 'delete']);

    $r->get('/admin/consultas', [Admin\MessageController::class, 'index']);
    $r->post('/admin/consultas/{id}/leida', [Admin\MessageController::class, 'toggle']);
    $r->post('/admin/consultas/{id}/borrar', [Admin\MessageController::class, 'delete']);

    $r->get('/admin/condiciones', [Admin\SaleTermsController::class, 'index']);
    $r->post('/admin/condiciones/{section}', [Admin\SaleTermsController::class, 'save']);
    $r->post('/admin/condiciones/{section}/activo', [Admin\SaleTermsController::class, 'toggle']);

    $r->get('/admin/pagos', [Admin\PaymentController::class, 'index']);
    $r->post('/admin/pagos/transferencia', [Admin\PaymentController::class, 'saveTransfer']);
    $r->post('/admin/pagos/{method}/activo', [Admin\PaymentController::class, 'toggle']);

    // Conectar la cuenta de Mercado Pago: solo el superadmin
    $r->get('/admin/mercadopago/conectar', [Admin\MercadoPagoController::class, 'connect']);
    $r->get('/admin/mercadopago/vuelta', [Admin\MercadoPagoController::class, 'callback']);
    $r->post('/admin/mercadopago/desconectar', [Admin\MercadoPagoController::class, 'disconnect']);

    $r->get('/admin/contenido/{group}', [Admin\SettingsController::class, 'form']);
    $r->post('/admin/contenido/{group}', [Admin\SettingsController::class, 'save']);

    // Cuentas del panel: solo el superadmin. El acceso que pide cada ruta está en Permission.
    $r->get('/admin/cuentas', [Admin\AccountController::class, 'index']);
    $r->get('/admin/cuentas/nueva', [Admin\AccountController::class, 'create']);
    $r->get('/admin/cuentas/{id}', [Admin\AccountController::class, 'edit']);
    $r->post('/admin/cuentas/{id}', [Admin\AccountController::class, 'save']);
    $r->post('/admin/cuentas/{id}/clave', [Admin\AccountController::class, 'password']);
    $r->post('/admin/cuentas/{id}/activo', [Admin\AccountController::class, 'setActive']);

    // Listas simples (config/listas.php): cupones, descuentos, envíos y preguntas
    $r->get('/admin/lista/{list}', [Admin\ListController::class, 'index']);
    $r->get('/admin/lista/{list}/nuevo', [Admin\ListController::class, 'create']);
    $r->get('/admin/lista/{list}/{id}', [Admin\ListController::class, 'edit']);
    $r->post('/admin/lista/{list}/{id}', [Admin\ListController::class, 'save']);
    $r->post('/admin/lista/{list}/{id}/borrar', [Admin\ListController::class, 'delete']);
};
