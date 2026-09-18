<?php

use App\Models\Caja\Caja;
use App\Models\Configuration\Sucursal;
use App\Models\User;
use App\Services\SucursalContext;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function createContextSucursal(string $code, bool $active = true): Sucursal
{
    return Sucursal::query()->create([
        'code' => $code,
        'codeSunat' => '0000',
        'serieFactura' => 'F'.$code,
        'serieBoleta' => 'B'.$code,
        'serieGuiaRemision' => 'V'.$code,
        'serieNotaCreditoFactura' => 'FC'.$code,
        'serieNotaCreditoBoleta' => 'BC'.$code,
        'serieNotaDebitoFactura' => 'FD'.$code,
        'serieNotaDebitoBoleta' => 'BD'.$code,
        'name' => 'Sucursal '.$code,
        'address' => 'Av. '.$code.' 100',
        'ubigeo' => '150101',
        'isActive' => $active,
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('permite al super administrador cambiar la sucursal activa', function () {
    $asignada = createContextSucursal('LIM');
    $seleccionada = createContextSucursal('AQP');
    $user = User::factory()->create(['sucursal_id' => $asignada->id]);
    $user->assignRole('SuperAdmin');

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('configuration.active-sucursal.update'), [
            'sucursal_id' => $seleccionada->id,
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(SucursalContext::SESSION_KEY, $seleccionada->id);
});

it('impide cambiar la sucursal a usuarios que no son super administradores', function () {
    $asignada = createContextSucursal('LIM');
    $seleccionada = createContextSucursal('AQP');
    $user = User::factory()->create(['sucursal_id' => $asignada->id]);
    $user->assignRole('Administrador');

    $this->actingAs($user)
        ->patch(route('configuration.active-sucursal.update'), [
            'sucursal_id' => $seleccionada->id,
        ])
        ->assertForbidden();

    $this->assertNull(session(SucursalContext::SESSION_KEY));
});

it('comparte el selector y usa la sucursal activa al registrar encomiendas', function () {
    $asignada = createContextSucursal('LIM');
    $seleccionada = createContextSucursal('AQP');
    createContextSucursal('CUS');
    $user = User::factory()->create(['sucursal_id' => $asignada->id]);
    $user->assignRole('SuperAdmin');
    Caja::query()->create([
        'user_id' => $user->id,
        'monto_apertura' => 100,
        'monto_cierre' => 0,
        'isActive' => true,
    ]);

    $this->actingAs($user)
        ->withSession([SucursalContext::SESSION_KEY => $seleccionada->id])
        ->get(route('encomiendas.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('package/encomiendas/register')
            ->where('sucursalOrigen.id', $seleccionada->id)
            ->where('branchContext.canSwitch', true)
            ->where('branchContext.active.id', $seleccionada->id)
            ->has('branchContext.options', 3));
});

it('permite al super administrador operar envíos sin una sucursal asignada', function () {
    $seleccionada = createContextSucursal('AQP');
    $destino = createContextSucursal('LIM');
    $user = User::factory()->create(['sucursal_id' => null]);
    $user->assignRole('SuperAdmin');

    $this->actingAs($user)
        ->withSession([SucursalContext::SESSION_KEY => $seleccionada->id])
        ->get(route('encomiendas.enviar', ['sucursal_dest_id' => $destino->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('package/encomiendas/enviar')
            ->where('sucursalDestId', $destino->id)
            ->where('branchContext.active.id', $seleccionada->id));
});

it('rechaza una sucursal inactiva y conserva el contexto anterior', function () {
    $asignada = createContextSucursal('LIM');
    $inactiva = createContextSucursal('AQP', false);
    $user = User::factory()->create(['sucursal_id' => $asignada->id]);
    $user->assignRole('SuperAdmin');

    $this->actingAs($user)
        ->withSession([SucursalContext::SESSION_KEY => $asignada->id])
        ->patch(route('configuration.active-sucursal.update'), [
            'sucursal_id' => $inactiva->id,
        ])
        ->assertSessionHasErrors('sucursal_id')
        ->assertSessionHas(SucursalContext::SESSION_KEY, $asignada->id);
});
