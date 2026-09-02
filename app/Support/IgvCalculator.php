<?php

namespace App\Support;

class IgvCalculator
{
    public const IGV_FACTOR = 0.18;

    public const DETRACCION_FACTOR = 0.04;

    public const DETRACCION_MIN_AMOUNT = 400.0;

    /**
     * @return array{base: float, igv: float, total: float}
     */
    public function splitFromTotal(float $montoIncluyeIgv, float $factor = self::IGV_FACTOR): array
    {
        $base = round($montoIncluyeIgv / (1 + $factor), 2);
        $igv = round($base * $factor, 2);

        return ['base' => $base, 'igv' => $igv, 'total' => round($base + $igv, 2)];
    }

    /**
     * @return array{mtoValorUnitario: float, mtoValorVenta: float, mtoBaseIgv: float, igv: float, totalImpuestos: float, mtoPrecioUnitario: float}
     */
    public function lineFromUnitPrice(float $precioUnitarioIncluyeIgv, float $cantidad, float $factor = self::IGV_FACTOR): array
    {
        $split = $this->splitFromTotal($precioUnitarioIncluyeIgv * $cantidad, $factor);

        return [
            'mtoValorUnitario' => $cantidad > 0 ? round($split['base'] / $cantidad, 4) : 0.0,
            'mtoValorVenta' => $split['base'],
            'mtoBaseIgv' => $split['base'],
            'igv' => $split['igv'],
            'totalImpuestos' => $split['igv'],
            'mtoPrecioUnitario' => $precioUnitarioIncluyeIgv,
        ];
    }

    public function requiresDetraccion(float $montoTotal): bool
    {
        return $montoTotal >= self::DETRACCION_MIN_AMOUNT;
    }

    public function detraccionMonto(float $montoTotal): float
    {
        return round($montoTotal * self::DETRACCION_FACTOR, 2);
    }
}
