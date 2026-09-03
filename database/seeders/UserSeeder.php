<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\ResolvesDemoSucursales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use ResolvesDemoSucursales;

    public function run(): void
    {
        [$lima, $arequipa] = $this->demoSucursales();

        User::query()->firstOrCreate(
            ['email' => 'admin.lima@brayanbrush.pe'],
            [
                'name' => 'Admin Lima',
                'password' => Hash::make('password'),
                'sucursal_id' => $lima->id,
                'is_active' => true,
            ],
        )->syncRoles(['Admin sucursal']);

        User::query()->firstOrCreate(
            ['email' => 'admin.arequipa@brayanbrush.pe'],
            [
                'name' => 'Admin Arequipa',
                'password' => Hash::make('password'),
                'sucursal_id' => $arequipa->id,
                'is_active' => true,
            ],
        )->syncRoles(['Admin sucursal']);
    }
}
