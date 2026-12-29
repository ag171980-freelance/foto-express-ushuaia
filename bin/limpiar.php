<?php
/* Borra las fotos de carritos abandonados y otros datos vencidos. El panel ya lo hace una vez
   por día al usarlo; esto sirve para programarlo como tarea (cron) si el hosting lo permite. */
declare(strict_types=1);

$container = require dirname(__DIR__) . '/src/bootstrap.php';
echo 'Fotos borradas: ' . $container->get(App\Services\Maintenance::class)->run() . "\n";
