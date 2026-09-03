<?php

namespace Database\Seeders\Concerns;

use App\Models\Configuration\Sucursal;

trait ResolvesDemoSucursales
{
    /**
     * @return array{0: Sucursal, 1: Sucursal}
     */
    private function demoSucursales(): array
    {
        return [
            Sucursal::query()->where('code', 'LIM')->firstOrFail(),
            Sucursal::query()->where('code', 'AQP')->firstOrFail(),
        ];
    }
}
