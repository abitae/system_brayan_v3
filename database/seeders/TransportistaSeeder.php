<?php

namespace Database\Seeders;

use App\Models\Configuration\Transportista;
use Illuminate\Database\Seeder;

class TransportistaSeeder extends Seeder
{
    public function run(): void
    {
        Transportista::query()->firstOrCreate(['dni' => '41234567'], [
            'type_code' => '1',
            'licencia' => 'Q41234567',
            'name' => 'Roberto Quispe Mamani',
            'tipo' => 'Principal',
            'isActive' => true,
        ]);

        Transportista::query()->firstOrCreate(['dni' => '45678901'], [
            'type_code' => '1',
            'licencia' => 'Q45678901',
            'name' => 'Miguel Ángel Rojas Salas',
            'tipo' => 'Principal',
            'isActive' => true,
        ]);
    }
}
