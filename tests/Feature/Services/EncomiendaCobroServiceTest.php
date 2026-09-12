<?php

use App\Models\Caja\Caja;
use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Models\User;
use App\Services\EncomiendaCobroService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function createCobroSucursal(string $code = 'LIM'): Sucursal
{
    return Sucursal::query()->create([
        'code' => $code,
        'codeSunat' => '0000',
        'serieFactura' => 'F001',
        'serieBoleta' => 'B001',
        'serieGuiaRemision' => 'V001',
        'serieNotaCreditoFactura' => 'FC01',
        'serieNotaCreditoBoleta' => 'BC01',
        'serieNotaDebitoFactura' => 'FD01',
        'serieNotaDebitoBoleta' => 'BD01',
        'name' => 'Sucursal '.$code,
        'address' => 'Av. Principal 123',
        'ubigeo' => '150101',
        'isActive' => true,
    ]);
}

/**
 * @return array{encomienda: Encomienda, caja: Caja, cliente: Customer, sucursal: Sucursal, destino: Sucursal, user: User}
 */
function createCobroContext(string $tipoComprobante = 'TICKET'): array
{
    $sucursal = createCobroSucursal();
    $destino = createCobroSucursal('ARE');
    $user = User::factory()->create(['sucursal_id' => $sucursal->id]);
    $cliente = Customer::query()->create([
        'type_code' => '1', 'code' => '12345678', 'name' => 'Cliente Prueba',
        'address' => 'Jr. Prueba 100', 'isActive' => true,
    ]);
    $destinatario = Customer::query()->create([
        'type_code' => '1', 'code' => '87654321', 'name' => 'Destinatario Prueba',
        'address' => 'Jr. Destino 200', 'isActive' => true,
    ]);
    $encomienda = Encomienda::query()->create([
        'code' => 'LIM-1001', 'user_id' => $user->id,
        'customer_id' => $cliente->id, 'sucursal_id' => $sucursal->id,
        'customer_dest_id' => $destinatario->id, 'sucursal_dest_id' => $destino->id,
        'customer_fact_id' => $cliente->id, 'cantidad' => 1, 'monto' => 100,
        'estado_pago' => 'CONTRA ENTREGA', 'tipo_pago' => 'Credito',
        'tipo_comprobante' => $tipoComprobante, 'estado_credito' => 'Pendiente',
        'estado_encomienda' => 'ENVIADO', 'pin' => 321, 'isActive' => true,
    ]);
    $encomienda->paquetes()->create([
        'cantidad' => 1, 'und_medida' => 'NIU', 'description' => 'Caja',
        'peso' => '2.00', 'amount' => 100, 'sub_total' => 100,
    ]);
    $caja = Caja::query()->create([
        'user_id' => $user->id, 'monto_apertura' => 20,
        'monto_cierre' => 20, 'isActive' => true,
    ]);

    return compact('encomienda', 'caja', 'cliente', 'sucursal', 'destino', 'user');
}

it('registra el pago sin alterar el estado logístico y conserva el crédito', function () {
    $context = createCobroContext();
    $service = app(EncomiendaCobroService::class);

    $service->applyPayment($context['encomienda'], $context['caja'], $context['cliente'], 'TICKET', 'Efectivo', 10, 'Cliente frecuente');

    $context['encomienda']->refresh();
    expect($context['encomienda']->estado_encomienda)->toBe('ENVIADO')
        ->and($context['encomienda']->estado_pago)->toBe('PAGADO')
        ->and($context['encomienda']->tipo_pago)->toBe('Credito')
        ->and($context['encomienda']->estado_credito)->toBe('Cancelado');
    expect($context['caja']->entries()->count())->toBe(1)
        ->and($context['caja']->exits()->count())->toBe(1);
});

it('no duplica movimientos al repetir la aplicación del mismo pago', function () {
    $context = createCobroContext();
    $service = app(EncomiendaCobroService::class);

    foreach ([1, 2] as $_attempt) {
        $service->applyPayment($context['encomienda']->refresh(), $context['caja'], $context['cliente'], 'TICKET', 'Yape', 5, 'Promoción');
    }

    expect($context['caja']->entries()->count())->toBe(1)
        ->and($context['caja']->exits()->count())->toBe(1);
});

it('rechaza un descuento igual al monto sin registrar movimientos', function () {
    $context = createCobroContext();

    expect(fn () => app(EncomiendaCobroService::class)->applyPayment(
        $context['encomienda'], $context['caja'], $context['cliente'],
        'TICKET', 'Efectivo', 100, 'Descuento inválido',
    ))->toThrow(ValidationException::class);

    expect($context['caja']->entries()->count())->toBe(0)
        ->and($context['caja']->exits()->count())->toBe(0);
});

it('emite una sola boleta local ante reintentos', function () {
    $context = createCobroContext('BOLETA');
    Company::query()->create([
        'ruc' => '20000000001', 'razonSocial' => 'Transportes Prueba SAC',
        'nombreComercial' => 'Transportes Prueba', 'address' => 'Av. Empresa 500',
        'sol_user' => 'MODDATOS', 'sol_pass' => 'MODDATOS', 'cert_path' => '',
        'production' => false,
    ]);
    $service = app(EncomiendaCobroService::class);

    $service->emitInvoiceIfNeeded($context['encomienda'], $context['sucursal']);
    $service->emitInvoiceIfNeeded($context['encomienda']->refresh(), $context['sucursal']);

    expect(Invoice::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(1);
});

it('entrega una encomienda previamente pagada sin registrar un segundo cobro', function () {
    $context = createCobroContext();
    $service = app(EncomiendaCobroService::class);
    $service->applyPayment($context['encomienda'], $context['caja'], $context['cliente'], 'TICKET', 'Efectivo', null, null);
    $context['encomienda']->update(['estado_encomienda' => 'RECIBIDO']);
    $destinationUser = User::factory()->create(['sucursal_id' => $context['destino']->id]);
    $destinationCaja = Caja::query()->create([
        'user_id' => $destinationUser->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    $this->seed(PermissionSeeder::class);
    $destinationUser->assignRole('Admin sucursal');
    $this->actingAs($destinationUser);

    $response = $this->post(route('encomiendas.entregar.store', $context['encomienda']), [
        'documento' => '87654321',
        'pin' => '321',
    ]);

    $response->assertSessionHasNoErrors();
    expect($context['encomienda']->refresh()->estado_encomienda)->toBe('ENTREGADO')
        ->and($context['caja']->entries()->count())->toBe(1)
        ->and($destinationCaja->entries()->count())->toBe(0);
});

it('mantiene los créditos cancelados disponibles en el historial filtrado', function () {
    $context = createCobroContext();
    app(EncomiendaCobroService::class)->applyPayment(
        $context['encomienda'], $context['caja'], $context['cliente'],
        'TICKET', 'Efectivo', null, null,
    );
    $this->seed(PermissionSeeder::class);
    $context['user']->assignRole('Admin sucursal');
    $this->actingAs($context['user']);

    $response = $this->get(route('encomiendas.cobrar', ['estado_credito' => 'Cancelado']));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('package/encomiendas/cobrar')
        ->has('encomiendas.data', 1)
        ->where('encomiendas.data.0.id', $context['encomienda']->id));
});

it('valida el pin definido por el cliente al entregar a domicilio', function () {
    $context = createCobroContext();
    $context['encomienda']->update([
        'estado_encomienda' => 'RECIBIDO',
        'estado_pago' => 'PAGADO',
        'isHome' => true,
    ]);
    $destinationUser = User::factory()->create(['sucursal_id' => $context['destino']->id]);
    Caja::query()->create([
        'user_id' => $destinationUser->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    $this->seed(PermissionSeeder::class);
    $destinationUser->assignRole('Admin sucursal');
    $this->actingAs($destinationUser);

    $invalidResponse = $this->post(route('encomiendas.domicilio.store', $context['encomienda']), [
        'documento' => '87654321',
        'pin' => '999',
    ]);

    $invalidResponse->assertSessionHasErrors('pin');
    expect($context['encomienda']->refresh()->estado_encomienda)->toBe('RECIBIDO');

    $validResponse = $this->post(route('encomiendas.domicilio.store', $context['encomienda']), [
        'documento' => '87654321',
        'pin' => '321',
    ]);

    $validResponse->assertSessionHasNoErrors();
    expect($context['encomienda']->refresh()->estado_encomienda)->toBe('ENTREGADO');
});
