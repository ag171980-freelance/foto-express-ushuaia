<?php
declare(strict_types=1);

namespace App\Services;

/** Modelos para diseñar un producto en la web (config/modelos.php). */
final class DesignModels
{
    /** Lo que manda la tienda cuando el cliente prefiere que el diseño lo arme el local. */
    public const BY_STORE = 'local';

    private ?array $products = null;

    /** null si el producto no se diseña en la web. */
    public function for(string $slug): ?array
    {
        $this->products ??= require ROOT . '/config/modelos.php';
        return $this->products[$slug] ?? null;
    }

    /** Nombre del modelo, o null si no existe. */
    public function name(string $slug, string $model): ?string
    {
        return $this->for($slug)['modelos'][$model]['nombre'] ?? null;
    }

    /** Lo que necesita assets/js/designer.js. */
    public function forShop(string $slug): ?array
    {
        $design = $this->for($slug);
        if (!$design) {
            return null;
        }
        $models = [];
        foreach ($design['modelos'] as $id => $m) {
            $models[] = [
                'id' => $id,
                'name' => $m['nombre'],
                'background' => $m['fondo'],
                'frames' => $m['marcos'] ?? [],
                'photos' => $m['fotos'],
                'shade' => $m['sombra'] ?? false,
                'text' => $m['texto'],
                'overlay' => isset($m['imagen']) ? asset($m['imagen']) : '',
            ];
        }
        return [
            'width' => $design['ancho'],
            'height' => $design['alto'],
            'mugs' => array_map(static fn ($path) => asset($path), $design['vista']),
            'magic' => $design['magicas'] ?? [],
            'sample' => asset($design['ejemplo']),
            'models' => $models,
        ];
    }
}
