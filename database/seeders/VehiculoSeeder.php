<?php

namespace Database\Seeders;

use App\Models\Configuration\Vehiculo;
use Illuminate\Database\Seeder;

class VehiculoSeeder extends Seeder
{
    public function run(): void
    {
        Vehiculo::query()->firstOrCreate(['placa' => 'ABC-123'], [
            'marca' => 'Volvo',
            'modelo' => 'FH 460',
            'tipo' => 'Camion',
            'color' => 'Blanco',
            'largo' => '12.5',
            'ancho' => '2.5',
            'alto' => '3.2',
            'pesoBruto' => '18000',
            'pesoNeto' => '9000',
            'mtc' => 'MTC-00123',
            'nroCirculacion' => 'C-00123',
            'codEmisor' => 'E001',
            'nroAutorizacion' => 'A-00123',
            'isActive' => true,
        ]);

        Vehiculo::query()->firstOrCreate(['placa' => 'XYZ-789'], [
            'marca' => 'Scania',
            'modelo' => 'R 450',
            'tipo' => 'Camion',
            'color' => 'Azul',
            'largo' => '11.0',
            'ancho' => '2.4',
            'alto' => '3.0',
            'pesoBruto' => '16000',
            'pesoNeto' => '8000',
            'mtc' => 'MTC-00789',
            'nroCirculacion' => 'C-00789',
            'codEmisor' => 'E002',
            'nroAutorizacion' => 'A-00789',
            'isActive' => true,
        ]);
    }
}
