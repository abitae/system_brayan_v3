<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'caja.index',
            'config.ruta',
            'menu.encomienda',
            'menu.entrega',
            'menu.facturacion',
            'menu.reporte',
            'menu.configuracion',
            'config.sucursal',
            'config.vehiculo',
            'config.transportista',
            'config.user',
            'config.role',
            'config.company',
            'report.encomienda',
            'report.contable',
            'report.ventas',
            'package.customer',
            'package.register',
            'package.send',
            'package.receive',
            'package.deliver',
            'package.record',
            'package.home',
            'package.return',
            'package.manifiesto',
            'package.cobrar',
            'message.frontend',
            'reclamaciones.frontend',
            'facturacion.ticket',
            'facturacion.invoice',
            'facturacion.despache',
            'facturacion.note',
            'facturacion.create-invoice',
            'facturacion.create-note',
            'facturacion.sunat',
            'facturacion.anular',
            'tutorial.video',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $sucursalPermissions = [
            'caja.index',
            'config.ruta',
            'menu.encomienda',
            'menu.entrega',
            'menu.facturacion',
            'menu.reporte',
            'report.encomienda',
            'report.contable',
            'report.ventas',
            'package.customer',
            'package.register',
            'package.send',
            'package.receive',
            'package.deliver',
            'package.record',
            'package.home',
            'package.return',
            'package.manifiesto',
            'package.cobrar',
            'message.frontend',
            'reclamaciones.frontend',
            'facturacion.ticket',
            'facturacion.invoice',
            'facturacion.despache',
            'facturacion.note',
            'facturacion.create-invoice',
            'facturacion.create-note',
            'facturacion.sunat',
            'facturacion.anular',
            'tutorial.video',
        ];

        $superAdmin = Role::findOrCreate('SuperAdmin', 'web');
        $superAdmin->syncPermissions(Permission::all());

        $administrador = Role::findOrCreate('Administrador', 'web');
        $administrador->syncPermissions(Permission::all());

        $adminSucursal = Role::findOrCreate('Admin sucursal', 'web');
        $adminSucursal->syncPermissions($sucursalPermissions);
    }
}
