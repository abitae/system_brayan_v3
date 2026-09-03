<?php

namespace Database\Seeders;

use App\Models\Configuration\Sucursal;
use Illuminate\Database\Seeder;

class SucursalSeeder extends Seeder
{
    public function run(): void
    {
        Sucursal::query()->firstOrCreate(['code' => 'LIM'], [
            'codeSunat' => '001',
            'igv' => 18,
            'serieFactura' => 'F001',
            'serieBoleta' => 'B001',
            'serieGuiaRemision' => 'T001',
            'serieNotaCreditoFactura' => 'FC01',
            'serieNotaCreditoBoleta' => 'BC01',
            'serieNotaDebitoFactura' => 'FD01',
            'serieNotaDebitoBoleta' => 'BD01',
            'color' => '#f97316',
            'name' => 'Agencia Lima Centro',
            'departamento' => 'LIMA',
            'provincia' => 'LIMA',
            'distrito' => 'LIMA',
            'urbanizacion' => 'CERCADO DE LIMA',
            'address' => 'Av. Argentina 123',
            'phone' => '014567890',
            'email' => 'lima@brayanbrush.pe',
            'ubigeo' => '150101',
            'isActive' => true,
        ]);

        Sucursal::query()->firstOrCreate(['code' => 'AQP'], [
            'codeSunat' => '002',
            'igv' => 18,
            'serieFactura' => 'F002',
            'serieBoleta' => 'B002',
            'serieGuiaRemision' => 'T002',
            'serieNotaCreditoFactura' => 'FC02',
            'serieNotaCreditoBoleta' => 'BC02',
            'serieNotaDebitoFactura' => 'FD02',
            'serieNotaDebitoBoleta' => 'BD02',
            'color' => '#0ea5e9',
            'name' => 'Agencia Arequipa',
            'departamento' => 'AREQUIPA',
            'provincia' => 'AREQUIPA',
            'distrito' => 'AREQUIPA',
            'urbanizacion' => 'CERCADO',
            'address' => 'Calle Mercaderes 456',
            'phone' => '054456789',
            'email' => 'arequipa@brayanbrush.pe',
            'ubigeo' => '040101',
            'isActive' => true,
        ]);
    }
}
