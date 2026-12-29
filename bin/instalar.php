<?php
/* Crea la base con los datos iniciales. Uso: php bin/instalar.php [--de-cero]
   --de-cero borra TODO lo que haya en la base, pedidos incluidos. */
declare(strict_types=1);

$container = require dirname(__DIR__) . '/src/bootstrap.php';
$config = $container->get(App\Core\Config::class);
$db = $config->get('db');
$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$exists = (bool) $pdo->query('SELECT 1 FROM information_schema.tables WHERE table_schema = ' . $pdo->quote($db['name']) . ' LIMIT 1')->fetchColumn();
if ($exists && !in_array('--de-cero', $argv, true)) {
    exit("La base {$db['name']} ya tiene tablas. No se tocó nada.\nPara borrarla y empezar de nuevo: php bin/instalar.php --de-cero\n");
}
if ($exists) {
    $pdo->exec("DROP DATABASE `{$db['name']}`");
}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$db['name']}`");
foreach (['schema', 'seed'] as $file) {
    $statement = $pdo->query((string) file_get_contents(ROOT . "/database/$file.sql"));
    while ($statement->nextRowset()) {
        // Recorre cada instrucción: así un error en cualquiera corta la instalación.
    }
}
echo "Base {$db['name']} lista. Ahora creá tu acceso: php bin/crear-admin.php\n";
