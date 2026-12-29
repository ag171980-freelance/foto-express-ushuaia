<?php
declare(strict_types=1);

/* Único punto de entrada. En el hosting, src/ y el resto de las carpetas
   privadas quedan un nivel por encima de esta (ver README). */

// Servidor de desarrollo de PHP: los archivos que existen se sirven directo.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
    if ($file && is_file($file) && str_starts_with($file, __DIR__ . '/')) {
        return false;
    }
}

const PUBLIC_DIR = __DIR__;

$container = require dirname(__DIR__) . '/src/bootstrap.php';
$container->get(App\Core\Kernel::class)->handle(App\Core\Request::fromGlobals())->send();
