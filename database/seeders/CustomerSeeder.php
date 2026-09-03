<?php

namespace Database\Seeders;

use App\Models\Package\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['type_code' => '1', 'code' => '45678912', 'name' => 'Juan Pérez Gómez', 'phone' => '987654321', 'email' => 'juan.perez@example.com', 'address' => 'Jr. Los Olivos 234, Lima', 'ubigeo' => '150101'],
            ['type_code' => '1', 'code' => '78912345', 'name' => 'María Torres Vega', 'phone' => '987654322', 'email' => 'maria.torres@example.com', 'address' => 'Av. Brasil 890, Lima', 'ubigeo' => '150101'],
            ['type_code' => '6', 'code' => '20487523691', 'name' => 'Comercial Andina S.A.C.', 'phone' => '014123456', 'email' => 'ventas@comercialandina.pe', 'address' => 'Av. Industrial 500, Lima', 'ubigeo' => '150101'],
            ['type_code' => '1', 'code' => '12345678', 'name' => 'Carlos Ramírez Soto', 'phone' => '987654323', 'email' => 'carlos.ramirez@example.com', 'address' => 'Calle Mercaderes 12, Arequipa', 'ubigeo' => '040101'],
            ['type_code' => '1', 'code' => '87654321', 'name' => 'Lucía Fernández Díaz', 'phone' => '987654324', 'email' => 'lucia.fernandez@example.com', 'address' => 'Urb. Vallecito 45, Arequipa', 'ubigeo' => '040101'],
            ['type_code' => '6', 'code' => '20601234567', 'name' => 'Distribuidora Sur E.I.R.L.', 'phone' => '054987654', 'email' => 'contacto@distribuidorasur.pe', 'address' => 'Av. Ejercito 300, Arequipa', 'ubigeo' => '040101'],
        ];

        foreach ($customers as $customer) {
            Customer::query()->firstOrCreate(
                ['type_code' => $customer['type_code'], 'code' => $customer['code']],
                [...$customer, 'isActive' => true],
            );
        }
    }
}
