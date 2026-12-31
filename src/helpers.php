<?php
declare(strict_types=1);

/* Funciones cortas para las plantillas y el resto del código. */

use App\Core\Config;
use App\Core\Container;
use App\Core\Session;
use App\Repositories\SalesRepository;
use App\Services\AdminAuth;
use App\Services\Permission;
use App\Services\Settings;

/** Sin argumentos o con el contenedor: lo devuelve. Con una clase: devuelve su instancia. */
function app(Container|string|null $target = null): object
{
    static $container;
    if ($target instanceof Container) {
        $container = $target;
    }
    return is_string($target) ? $container->get($target) : $container;
}

/** Escapa un texto para mostrarlo en HTML. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Dirección dentro del sitio, con la subcarpeta si la hay. */
function url(string $path = '/'): string
{
    return app(Config::class)->basePath() . $path;
}

/** Dirección completa, para los mails. */
function absolute_url(string $path = '/'): string
{
    return rtrim((string) app(Config::class)->get('base_url'), '/') . $path;
}

/** Archivo de public/, con una versión que cambia al modificarlo. */
function asset(string $path): string
{
    $file = PUBLIC_DIR . '/' . $path;
    return url('/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Mapa que versiona los módulos que se importan entre sí: sin esto el navegador puede seguir usando los viejos. */
function js_import_map(): string
{
    static $json = null;
    if ($json !== null) {
        return $json;
    }
    $map = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(PUBLIC_DIR . '/assets/js', FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->getExtension() === 'js') {
            $path = 'assets/js/' . str_replace('\\', '/', $files->getSubPathname());
            $map[url('/' . $path)] = asset($path);
        }
    }
    ksort($map);
    return $json = json_encode(['imports' => $map], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
}

function setting(string $key): string|int|bool
{
    return app(Settings::class)->get($key);
}

function money(int|float $amount): string
{
    return "$\u{00A0}" . number_format((float) $amount, 0, ',', '.');
}

/** Las cuentas de billeteras, como Mercado Pago, tienen CVU: empieza con 000. */
function bank_code_label(): string
{
    return str_starts_with((string) setting('bank_cbu'), '000') ? 'CVU' : 'CBU';
}

/** ¿Hay envíos a domicilio? Sin zonas activas solo se retira en la sucursal, y la web no los menciona. */
function has_shipping(): bool
{
    static $has = null;
    return $has ??= app(SalesRepository::class)->shippingZones() !== [];
}

function digits(string $value): string
{
    return (string) preg_replace('/\D+/', '', $value);
}

function plural(int $count, string $one, string $many): string
{
    return $count . ' ' . ($count === 1 ? $one : $many);
}

function lc_first(string $text): string
{
    return mb_strtolower(mb_substr($text, 0, 1)) . mb_substr($text, 1);
}

function slugify(string $text): string
{
    $ascii = strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', '×' => 'x', ',' => '-']);
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
}

/** Dirección única a partir de un nombre: si ya existe, le suma -2, -3, etc. */
function unique_slug(string $name, string $fallback, callable $exists): string
{
    $base = slugify($name) ?: $fallback;
    $slug = $base;
    for ($i = 2; $exists($slug); $i++) {
        $slug = "$base-$i";
    }
    return $slug;
}

/** Texto de varias líneas como párrafos. */
function paragraphs(string $text): string
{
    $lines = array_filter(array_map('trim', explode("\n", $text)), static fn ($line) => $line !== '');
    return implode('', array_map(static fn ($line) => '<p>' . e($line) . '</p>', $lines));
}

function date_es(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '';
    }
    $months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $time = strtotime($date);
    return date('j', $time) . ' de ' . $months[(int) date('n', $time) - 1] . ' de ' . date('Y', $time) . ($withTime ? date(', H:i', $time) : '');
}

function file_size(int $bytes): string
{
    return $bytes >= 1073741824
        ? number_format($bytes / 1073741824, 1, ',', '.') . ' GB'
        : number_format($bytes / 1048576, 1, ',', '.') . ' MB';
}

/** Valor de php.ini en bytes: "40M" => 41943040. */
function ini_bytes(string $key): int
{
    $value = trim((string) ini_get($key));
    $units = ['K' => 1024, 'M' => 1024 ** 2, 'G' => 1024 ** 3];
    return (int) $value * ($units[strtoupper(substr($value, -1))] ?? 1);
}

function icon(string $name, bool $filled = false): string
{
    return '<i class="ph' . ($filled ? '-fill' : '') . ' ph-' . e($name) . '" aria-hidden="true"></i>';
}

/** ¿La cuenta que ingresó al panel tiene este acceso? Se usa para no mostrar botones que el servidor va a rechazar. */
function admin_can(Permission $permission): bool
{
    return app(AdminAuth::class)->can($permission);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(app(Session::class)->csrfToken()) . '">';
}

/** Enlace de WhatsApp al local, o a otro número. Vacío si no hay número cargado. */
function whatsapp_url(string $text = '', ?string $number = null): string
{
    $number = digits($number ?? (string) setting('whatsapp'));
    return $number === '' ? '' : "https://wa.me/$number" . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
