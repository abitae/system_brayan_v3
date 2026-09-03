<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SunatCatalogSeeder::class,
            PermissionSeeder::class,
            CompanySeeder::class,
            SucursalSeeder::class,
            VehiculoSeeder::class,
            TransportistaSeeder::class,
            SucursalConfigurationSeeder::class,
            UserSeeder::class,
            CustomerSeeder::class,
            FrontendDemoSeeder::class,
            DemoEncomiendaSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@open9.dev',
            'password' => Hash::make('admin123'),
        ])->assignRole('SuperAdmin');
    }
}
