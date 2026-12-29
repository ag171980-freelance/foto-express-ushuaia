<?php
declare(strict_types=1);

/* Prepara la aplicación y devuelve el contenedor. Lo usan la web y los comandos de bin/. */

use App\Core\Config;
use App\Core\Container;

define('ROOT', dirname(__DIR__));
// En el hosting la carpeta pública suele llamarse public_html: la define index.php.
defined('PUBLIC_DIR') || define('PUBLIC_DIR', is_dir(ROOT . '/public') ? ROOT . '/public' : ROOT . '/public_html');

spl_autoload_register(static function (string $class): void {
    $prefixes = ['App\\' => ROOT . '/src/', 'PHPMailer\\PHPMailer\\' => ROOT . '/lib/PHPMailer/'];
    foreach ($prefixes as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require ROOT . '/src/helpers.php';

$configFile = ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Falta config/config.php: copiá config/config.example.php y completalo.');
}

$config = new Config(require $configFile);
date_default_timezone_set($config->get('timezone', 'America/Argentina/Ushuaia'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', $config->get('debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php.log');

$container = new Container();
$container->set(Config::class, $config);
app($container);

return $container;
