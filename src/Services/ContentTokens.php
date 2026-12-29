<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\SalesRepository;

/** Reemplaza {compra_minima}, {horario} y demás en los textos, para que no queden desactualizados. */
final class ContentTokens
{
    public const AVAILABLE = ['{compra_minima}', '{urgente_tiempo}', '{urgente_precio}', '{direccion}', '{horario}', '{descuentos}'];

    private ?array $values = null;

    public function __construct(private Settings $settings, private SalesRepository $sales)
    {
    }

    public function fill(string $text): string
    {
        $this->values ??= [
            '{compra_minima}' => money((int) $this->settings->get('min_order')),
            '{urgente_tiempo}' => (string) $this->settings->get('urgent_time'),
            '{urgente_precio}' => money((int) $this->settings->get('urgent_price')),
            '{direccion}' => $this->settings->fullAddress(),
            '{horario}' => 'de ' . lc_first((string) $this->settings->get('hours')),
            '{descuentos}' => $this->discounts(),
        ];
        return strtr($text, $this->values);
    }

    /** "10% desde 50, 15% desde 100 y 20% desde 200" */
    private function discounts(): string
    {
        $parts = array_map(static fn ($t) => "{$t['percent']}% desde {$t['min_qty']}", $this->sales->volumeDiscounts());
        $last = array_pop($parts);
        return $parts ? implode(', ', $parts) . " y $last" : (string) $last;
    }
}
