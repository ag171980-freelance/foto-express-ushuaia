<?php
/* Pone al día una base que ya existe, sin tocar sus datos. Se puede correr más de una vez.
   Uso: php bin/actualizar.php */
declare(strict_types=1);

$container = require dirname(__DIR__) . '/src/bootstrap.php';
$db = $container->get(App\Core\Database::class);
$missing = static fn (string $table, string $column): bool => !$db->value(
    'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
    [$table, $column]
);
$done = 0;
$step = static function (string $label, string $sql) use ($db, &$done): void {
    $db->pdo()->exec($sql);
    echo "- $label\n";
    $done++;
};

// 30/12/2026: roles. Las cuentas que ya existían quedan como superadmin; las nuevas nacen como admin.
if ($missing('admins', 'role')) {
    $step('Rol de cada cuenta', "ALTER TABLE admins ADD role ENUM('superadmin','admin') NOT NULL DEFAULT 'superadmin' AFTER password_hash");
}
$db->pdo()->exec("ALTER TABLE admins ALTER role SET DEFAULT 'admin'");
if ($missing('admins', 'permissions')) {   // los admin que ya existan quedan con los accesos habituales
    $defaults = App\Services\Permission::join(App\Services\Permission::DEFAULTS);
    $step('Accesos de cada cuenta', "ALTER TABLE admins ADD permissions VARCHAR(255) NOT NULL DEFAULT '$defaults' AFTER role");
    $db->pdo()->exec("ALTER TABLE admins ALTER permissions SET DEFAULT ''");
}
if ($missing('admins', 'is_active')) {
    $step('Cuentas activas', 'ALTER TABLE admins ADD is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER permissions');
}
if ($missing('orders', 'paid_by')) {
    $step('Quién confirmó cada pago', 'ALTER TABLE orders ADD paid_by INT UNSIGNED NULL AFTER paid_at, ADD FOREIGN KEY (paid_by) REFERENCES admins (id) ON DELETE SET NULL');
}
// 31/12/2026: productos fuera de la compra mínima y texto del cliente (la frase de las tazas).
if ($missing('products', 'skips_minimum')) {
    $step('Productos sin compra mínima', 'ALTER TABLE products ADD skips_minimum TINYINT(1) NOT NULL DEFAULT 0 AFTER has_volume_discount');
}
if ($missing('products', 'note_label')) {
    $step('Texto del cliente en un producto', "ALTER TABLE products ADD note_label VARCHAR(60) NOT NULL DEFAULT '' AFTER skips_minimum");
}
echo $done ? "Base actualizada.\n" : "La base ya estaba al día.\n";
