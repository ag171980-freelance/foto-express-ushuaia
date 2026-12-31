<?php
/* Controla los modelos de config/modelos.php: medidas, formas, letras e imágenes.
   Uso: php tests/modelos.php */
declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];
$count = 0;
foreach (require $root . '/config/modelos.php' as $slug => $design) {
    foreach ([...array_values($design['vista']), $design['ejemplo']] as $image) {
        if (!is_file("$root/public/$image")) {
            $failures[] = "$slug: falta la imagen $image";
        }
    }
    foreach ($design['modelos'] as $id => $model) {
        $count++;
        $check = static function (bool $isOk, string $problem) use (&$failures, $slug, $id): void {
            if (!$isOk) {
                $failures[] = "$slug, $id: $problem";
            }
        };
        $isInside = static fn (array $box): bool => $box[0] >= 0 && $box[1] >= 0 && $box[2] > 0 && $box[3] > 0
            && $box[0] + $box[2] <= $design['ancho'] && $box[1] + $box[3] <= $design['alto'];
        $check((bool) preg_match('/^[a-z0-9-]+$/', (string) $id) && $id !== 'local', 'el identificador va en minúsculas y no puede ser "local"');
        $check($model['fotos'] !== [], 'no tiene lugar para la foto');
        foreach ($model['fotos'] as $photo) {
            $check(count($photo) === 6 && $isInside($photo), 'una foto se sale del diseño');
            $check(in_array($photo[4] ?? '', ['rectangulo', 'redondeada', 'circulo', 'corazon'], true), 'la forma de una foto no existe');
        }
        foreach ($model['marcos'] ?? [] as $frame) {
            $check(count($frame) === 6 && $isInside($frame), 'un marco se sale del diseño');
        }
        $check(count($model['texto']) === 7 && $isInside($model['texto']), 'el texto se sale del diseño');
        $check(in_array($model['texto'][5] ?? '', ['hand', 'sans'], true), 'la letra no existe');
        $check(!isset($model['imagen']) || is_file("$root/public/{$model['imagen']}"), 'falta la imagen');
    }
}
echo $failures ? implode("\n", $failures) . "\n" : "Todo bien: $count modelos.\n";
exit($failures ? 1 : 0);
