<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\AdminAuth;
use Throwable;

/** Recibe el pedido, controla permisos, llama al controlador y convierte los errores en respuestas. */
final class Kernel
{
    private const PUBLIC_ADMIN_PATHS = '#^/admin/(ingresar|recuperar(/[^/]+)?)$#D';
    /** Los llama otro servidor: no tienen sesión y se controlan por su firma. */
    private const SIGNED_PATHS = ['/avisos/mercadopago'];

    public function __construct(
        private Container $container,
        private Config $config,
        private Session $session,
        private View $view
    ) {
    }

    public function handle(Request $request): Response
    {
        $this->container->set(Request::class, $request);
        try {
            return $this->dispatch($request);
        } catch (HttpException $e) {
            return $this->error($request, $e->status, $e->getMessage(), $e->data);
        } catch (Throwable $e) {
            error_log((string) $e);
            $message = $this->config->get('debug') ? (string) $e : 'Algo falló de nuestro lado. Probá de nuevo en un rato.';
            return $this->error($request, 500, $message);
        }
    }

    private function dispatch(Request $request): Response
    {
        $router = new Router();
        (require ROOT . '/src/routes.php')($router);
        [[$class, $action], $params] = $router->match($request->method, $request->path);

        if ($this->needsAdmin($request->path)) {
            $auth = $this->container->get(AdminAuth::class);
            if (!$auth->user()) {
                return Response::redirect('/admin/ingresar');
            }
            if (!$auth->canRun($class, $action, $params)) {
                if ($request->path === '/admin' && $request->method !== 'POST') {   // el inicio del panel son los pedidos: va a la primera sección que sí puede ver
                    return Response::redirect($auth->home());
                }
                throw new HttpException(403, 'Tu cuenta no tiene permiso para esto. Pedíselo al dueño del local.');
            }
        }
        if ($request->method === 'POST' && !in_array($request->path, self::SIGNED_PATHS, true)) {
            $this->checkPost($request);
        }
        return $this->container->get($class)->$action($request, ...array_values($params));
    }

    private function needsAdmin(string $path): bool
    {
        return ($path === '/admin' || str_starts_with($path, '/admin/')) && !preg_match(self::PUBLIC_ADMIN_PATHS, $path);
    }

    private function checkPost(Request $request): void
    {
        if ($request->exceedsPostLimit()) {
            throw new HttpException(413, 'El archivo es demasiado pesado.');
        }
        $token = $request->header('X-CSRF-Token') ?: $request->input('_token');
        if (!$this->session->isValidCsrf($token)) {
            throw new HttpException(419, 'La página estuvo abierta mucho tiempo. Recargala y probá de nuevo.');
        }
    }

    private function error(Request $request, int $status, string $message, array $data = []): Response
    {
        if ($request->isApi()) {
            return Response::json(['error' => $message] + $data, $status);
        }
        try {
            $html = $this->view->render('errors/error', ['title' => 'Error', 'status' => $status, 'message' => $message, 'inPanel' => $this->needsAdmin($request->path)]);
        } catch (Throwable) {
            $html = '<h1>Error</h1><p>' . e($message) . '</p>';   // por ejemplo, sin conexión a la base
        }
        return Response::html($html, $status);
    }
}
