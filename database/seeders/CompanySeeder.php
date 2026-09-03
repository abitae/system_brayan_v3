<?php

namespace Database\Seeders;

use App\Models\Configuration\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::query()->firstOrCreate([], [
            'ruc' => '20000000001',
            'razonSocial' => 'Corporacion Logistico Brayan Brush E.I.R.L.',
            'nombreComercial' => 'Brayan Brush',
            'address' => 'Av. Argentina 123, Cercado de Lima',
            'email' => 'contacto@brayanbrush.pe',
            'telephone' => '014567890',
            'ubigeo' => '150101',
            'ctaBanco' => '191-1234567-0-12',
            'pin' => '123',
            'nroMtc' => '12345',
            'sol_user' => 'MODDATOS',
            'sol_pass' => 'MODDATOS',
            'cert_path' => '',
            'client_id' => null,
            'client_secret' => null,
            'production' => false,
        ]);
    }
}
