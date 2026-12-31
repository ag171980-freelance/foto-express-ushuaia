<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Calcula el total de un pedido. Es la única cuenta que vale: la de cart.js solo muestra
 * el precio mientras se arma el carrito y tiene que dar lo mismo (ver tests/).
 */
final class PriceCalculator
{
    /**
     * @param array[] $lines     Cada una con group (tamaño y papel), unit, qty, hasVolumeDiscount y skipsMinimum.
     * @param array[] $discounts min_qty y percent, de menor a mayor.
     * @return array Líneas con su descuento, y los totales.
     */
    public static function calculate(
        array $lines,
        array $discounts,
        int $minOrder,
        int $couponPercent = 0,
        int $shipping = 0,
        int $urgent = 0,
        int $feePercent = 0
    ): array {
        // El descuento mira todas las copias del mismo tamaño y papel, aunque estén en líneas distintas.
        $qtyByGroup = [];
        foreach ($lines as $line) {
            $qtyByGroup[$line['group']] = ($qtyByGroup[$line['group']] ?? 0) + $line['qty'];
        }

        foreach ($lines as &$line) {
            $percent = $line['hasVolumeDiscount'] ? self::percentFor($qtyByGroup[$line['group']], $discounts) : 0;
            $line['gross'] = $line['unit'] * $line['qty'];
            $line['discount'] = self::percentOf($line['gross'], $percent);
            $line['total'] = $line['gross'] - $line['discount'];
        }
        unset($line);

        $subtotal = array_sum(array_column($lines, 'gross'));
        $volumeDiscount = array_sum(array_column($lines, 'discount'));
        $couponDiscount = self::percentOf($subtotal - $volumeDiscount, $couponPercent);
        $products = $subtotal - $volumeDiscount - $couponDiscount;
        // La compra mínima mira solo los productos que cuentan para ella.
        $counted = array_filter($lines, static fn ($line) => !$line['skipsMinimum']);
        $countedTotal = array_sum(array_column($counted, 'total'));
        $countedTotal -= self::percentOf($countedTotal, $couponPercent);
        $minimumAdjustment = $counted ? max(0, $minOrder - $countedTotal) : 0;
        $base = $products + $minimumAdjustment + $shipping + $urgent;
        $fee = self::percentOf($base, $feePercent);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'volumeDiscount' => $volumeDiscount,
            'couponDiscount' => $couponDiscount,
            'minimumAdjustment' => $minimumAdjustment,
            'shipping' => $shipping,
            'urgent' => $urgent,
            'fee' => $fee,
            'total' => $base + $fee,
        ];
    }

    private static function percentFor(int $qty, array $discounts): int
    {
        $percent = 0;
        foreach ($discounts as $discount) {
            if ($qty >= $discount['min_qty']) {
                $percent = (int) $discount['percent'];
            }
        }
        return $percent;
    }

    private static function percentOf(int $amount, int $percent): int
    {
        return (int) round($amount * $percent / 100);
    }
}
