<?php

namespace Database\Seeders;

use App\Models\Configuration\SucursalConfiguration;
use App\Models\Configuration\Transportista;
use App\Models\Configuration\Vehiculo;
use Database\Seeders\Concerns\ResolvesDemoSucursales;
use Illuminate\Database\Seeder;

class SucursalConfigurationSeeder extends Seeder
{
    use ResolvesDemoSucursales;

    public function run(): void
    {
        [$lima, $arequipa] = $this->demoSucursales();
        $vehiculo = Vehiculo::query()->where('placa', 'ABC-123')->firstOrFail();
        $transportista = Transportista::query()->where('dni', '41234567')->firstOrFail();

        SucursalConfiguration::query()->updateOrCreate(
            ['sucursal_id' => $lima->id, 'sucursal_destino_id' => $arequipa->id],
            [
                'vehiculo_id' => $vehiculo->id,
                'transportista_id' => $transportista->id,
                'date_config' => now(),
                'isActive' => true,
            ],
        );

        SucursalConfiguration::query()->updateOrCreate(
            ['sucursal_id' => $arequipa->id, 'sucursal_destino_id' => $lima->id],
            [
                'vehiculo_id' => $vehiculo->id,
                'transportista_id' => $transportista->id,
                'date_config' => now(),
                'isActive' => true,
            ],
        );
    }
}
