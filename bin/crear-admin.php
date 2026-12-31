<?php
/* Crea una cuenta de superadmin. Si el correo ya existe, le cambia la contraseña y la activa, sin tocar su rol.
   Las cuentas de rol admin las crea el superadmin desde el panel, en Cuentas.
   Uso: php bin/crear-admin.php "Nombre" correo@ejemplo.com
   La contraseña se genera sola y se muestra una única vez. */
declare(strict_types=1);

$container = require dirname(__DIR__) . '/src/bootstrap.php';
[, $name, $email] = $argv + [null, '', ''];
if ($name === '' || !App\Core\Validator::isEmail($email)) {
    exit("Uso: php bin/crear-admin.php \"Nombre\" correo@ejemplo.com\n");
}
$password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=');
$container->get(App\Core\Database::class)->run(
    "INSERT INTO admins (name, email, password_hash, role) VALUES (?, ?, ?, 'superadmin') ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), is_active = 1",
    [$name, mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT)]
);
echo "Acceso listo.\nCorreo: $email\nContraseña: $password\nCambiala desde el panel, en Contraseña.\n";
