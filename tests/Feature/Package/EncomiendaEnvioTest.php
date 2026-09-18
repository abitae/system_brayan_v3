<?php

use App\Models\Caja\Caja;
use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Configuration\SucursalConfiguration;
use App\Models\Configuration\Transportista;
use App\Models\Configuration\Vehiculo;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Models\User;
use App\Services\InvoiceEmissionService;
use App\Services\SucursalContext;
use Database\Seeders\PermissionSeeder;

function createEnvioSucursal(string $code): Sucursal
{
    return Sucursal::query()->create([
        'code' => $code, 'codeSunat' => '0000', 'serieFactura' => 'F'.$code,
        'serieBoleta' => 'B'.$code, 'serieGuiaRemision' => 'V'.$code,
        'serieNotaCreditoFactura' => 'FC'.$code, 'serieNotaCreditoBoleta' => 'BC'.$code,
        'serieNotaDebitoFactura' => 'FD'.$code, 'serieNotaDebitoBoleta' => 'BD'.$code,
        'name' => 'Sucursal '.$code, 'address' => 'Av. '.$code.' 100',
        'ubigeo' => '150101', 'isActive' => true,
    ]);
}

function createEnvioCustomer(string $code, string $name): Customer
{
    return Customer::query()->create([
        'type_code' => '1', 'code' => $code, 'name' => $name,
        'address' => 'Jr. '.$name.' 100', 'phone' => '999999999', 'isActive' => true,
    ]);
}

/**
 * @return array{encomienda: Encomienda, user: User, remitente: Customer, destinatario: Customer, origen: Sucursal, destino: Sucursal}
 */
function createEditableEncomienda(string $estadoPago = 'CONTRA ENTREGA'): array
{
    $origen = createEnvioSucursal('L01');
    $destino = createEnvioSucursal('A01');
    $user = User::factory()->create(['sucursal_id' => $origen->id]);
    $remitente = createEnvioCustomer('12345678', 'Remitente');
    $destinatario = createEnvioCustomer('87654321', 'Destinatario');
    $encomienda = Encomienda::query()->create([
        'code' => 'L01-1001', 'user_id' => $user->id,
        'customer_id' => $remitente->id, 'sucursal_id' => $origen->id,
        'customer_dest_id' => $destinatario->id, 'sucursal_dest_id' => $destino->id,
        'customer_fact_id' => $remitente->id, 'cantidad' => 1, 'monto' => 50,
        'estado_pago' => $estadoPago, 'tipo_pago' => $estadoPago === 'PAGADO' ? 'Contado' : 'Credito',
        'tipo_comprobante' => 'TICKET', 'estado_credito' => $estadoPago === 'PAGADO' ? 'Cancelado' : 'Pendiente',
        'estado_encomienda' => 'REGISTRADO', 'pin' => 456,
        'isHome' => false, 'isActive' => true,
    ]);
    $encomienda->paquetes()->create([
        'cantidad' => 1, 'und_medida' => 'NIU', 'description' => 'Caja original',
        'peso' => '2.00', 'amount' => 50, 'sub_total' => 50,
    ]);

    return compact('encomienda', 'user', 'remitente', 'destinatario', 'origen', 'destino');
}

function createEnvioCompany(): Company
{
    return Company::query()->create([
        'ruc' => '20000000001', 'razonSocial' => 'Transportes Prueba SAC',
        'nombreComercial' => 'Transportes Prueba', 'address' => 'Av. Empresa 500',
        'sol_user' => 'MODDATOS', 'sol_pass' => 'MODDATOS', 'cert_path' => '',
        'production' => false,
    ]);
}

function editablePayload(float $amount = 75): array
{
    return [
        'destinatario_address' => 'Jr. Dirección nueva 200',
        'destinatario_phone' => '988888888',
        'isHome' => false,
        'paquetes' => [[
            'cantidad' => 2, 'und_medida' => 'NIU', 'description' => 'Caja editada',
            'peso' => 3, 'amount' => $amount,
        ]],
    ];
}

it('sincroniza la encomienda y el ticket al editar paquetes pendientes', function () {
    createEnvioCompany();
    $context = createEditableEncomienda();
    $ticket = app(InvoiceEmissionService::class)->emitTicket($context['encomienda']);
    $context['encomienda']->update(['doc_ticket' => $ticket->id]);
    $this->seed(PermissionSeeder::class);
    $context['user']->assignRole('Admin sucursal');
    $this->actingAs($context['user']);

    $response = $this->put(route('encomiendas.enviar.update', $context['encomienda']), editablePayload());

    $response->assertSessionHasNoErrors();
    $context['encomienda']->refresh();
    $ticket->refresh();
    expect((float) $context['encomienda']->monto)->toBe(150.0)
        ->and((float) $context['encomienda']->cantidad)->toBe(2.0)
        ->and((float) $ticket->mtoImpVenta)->toBe(150.0)
        ->and($ticket->details()->count())->toBe(1)
        ->and((float) $ticket->details()->first()->mtoPrecioUnitario)->toBe(75.0);
});

it('rechaza cambios de paquetes después del pago', function () {
    createEnvioCompany();
    $context = createEditableEncomienda('PAGADO');
    $ticket = app(InvoiceEmissionService::class)->emitTicket($context['encomienda']);
    $context['encomienda']->update(['doc_ticket' => $ticket->id]);
    $this->seed(PermissionSeeder::class);
    $context['user']->assignRole('Admin sucursal');
    $this->actingAs($context['user']);

    $response = $this->put(route('encomiendas.enviar.update', $context['encomienda']), editablePayload());

    $response->assertSessionHasErrors('paquetes');
    expect((float) $context['encomienda']->refresh()->monto)->toBe(50.0)
        ->and((float) $ticket->refresh()->mtoImpVenta)->toBe(50.0);
});

it('rechaza cambios incluidos en una guía emitida', function () {
    $context = createEditableEncomienda();
    $context['encomienda']->update(['doc_guia' => 99]);
    $payload = editablePayload(50);
    $payload['isHome'] = true;
    $this->seed(PermissionSeeder::class);
    $context['user']->assignRole('Admin sucursal');
    $this->actingAs($context['user']);

    $response = $this->put(route('encomiendas.enviar.update', $context['encomienda']), $payload);

    $response->assertSessionHasErrors('encomienda');
    expect($context['encomienda']->refresh()->isHome)->toBeFalse();
});

it('requiere confirmar el pin del cliente también para entrega a domicilio', function () {
    $context = createEditableEncomienda();
    Caja::query()->create([
        'user_id' => $context['user']->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    $this->seed(PermissionSeeder::class);
    $context['user']->assignRole('Admin sucursal');
    $this->actingAs($context['user']);
    $payload = [
        'sucursal_id' => $context['origen']->id,
        'remitente_id' => $context['remitente']->id,
        'destinatario_id' => $context['destinatario']->id,
        'isHome' => true, 'isPickupHome' => false, 'isReturn' => false,
        'sucursal_dest_id' => $context['destino']->id,
        'paquetes' => [[
            'cantidad' => 1, 'und_medida' => 'NIU', 'description' => 'Caja',
            'peso' => 2, 'amount' => 50,
        ]],
        'customer_fact_id' => $context['destinatario']->id,
        'estado_pago' => 'CONTRA ENTREGA', 'tipo_comprobante' => 'TICKET',
        'metodo_pago' => 'Efectivo', 'partida_direccion' => 'Av. Origen 100',
        'partida_ubigeo' => '150101', 'llegada_direccion' => 'Av. Destino 200',
        'llegada_ubigeo' => '040101', 'pin1' => '654', 'pin2' => '321',
    ];

    $response = $this->post(route('encomiendas.store'), $payload);

    $response->assertSessionHasErrors('pin2');
    expect(Encomienda::query()->count())->toBe(1);
});

it('registra solo un ticket y conserva las últimas direcciones domiciliarias', function (string $estadoPago) {
    createEnvioCompany();
    $context = createEditableEncomienda();
    $vehiculo = Vehiculo::query()->create([
        'placa' => 'ABC123', 'marca' => 'Volvo', 'modelo' => 'FH',
        'tipo' => 'Camión', 'isActive' => true,
    ]);
    $transportista = Transportista::query()->create([
        'type_code' => '1', 'dni' => '44556677', 'licencia' => 'Q12345678',
        'name' => 'Chofer Prueba', 'tipo' => 'Interno', 'isActive' => true,
    ]);
    SucursalConfiguration::query()->create([
        'sucursal_id' => $context['origen']->id,
        'sucursal_destino_id' => $context['destino']->id,
        'vehiculo_id' => $vehiculo->id, 'transportista_id' => $transportista->id,
        'date_config' => now()->toDateString(), 'isActive' => true,
    ]);
    Caja::query()->create([
        'user_id' => $context['user']->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    $this->seed(PermissionSeeder::class);
    $context['user']->assignRole('Admin sucursal');
    $this->actingAs($context['user']);
    $payload = [
        'sucursal_id' => $context['origen']->id,
        'remitente_id' => $context['remitente']->id,
        'destinatario_id' => $context['destinatario']->id,
        'isHome' => true, 'isPickupHome' => true, 'isReturn' => false,
        'sucursal_dest_id' => $context['destino']->id,
        'paquetes' => [[
            'cantidad' => 1, 'und_medida' => 'NIU', 'description' => 'Caja domicilio',
            'peso' => 2, 'amount' => 50,
        ]],
        'customer_fact_id' => $context['destinatario']->id,
        'estado_pago' => $estadoPago, 'tipo_comprobante' => 'FACTURA',
        'metodo_pago' => 'Efectivo', 'partida_direccion' => 'Av. Origen 100',
        'partida_ubigeo' => '150101', 'llegada_direccion' => 'Av. Destino 200',
        'llegada_ubigeo' => '040101', 'pin1' => '654', 'pin2' => '654',
    ];

    $response = $this->post(route('encomiendas.store'), $payload);

    $response->assertSessionHasNoErrors();
    $encomienda = Encomienda::query()->latest('id')->firstOrFail();

    expect((int) $encomienda->pin)->toBe(654)
        ->and($encomienda->tipo_comprobante)->toBe('TICKET')
        ->and($encomienda->customer_fact_id)->toBe($context['remitente']->id)
        ->and($encomienda->doc_ticket)->not->toBeNull()
        ->and($encomienda->doc_guia)->toBeNull()
        ->and($encomienda->doc_factura)->toBeNull();
    expect($context['remitente']->refresh())
        ->address->toBe('Av. Origen 100')
        ->ubigeo->toBe('150101');
    expect($context['destinatario']->refresh())
        ->address->toBe('Av. Destino 200')
        ->ubigeo->toBe('040101');
})->with([
    'pagada' => 'PAGADO',
    'contra entrega' => 'CONTRA ENTREGA',
]);

it('registra importes de un millón como super administrador sin sucursal asignada', function () {
    createEnvioCompany();
    $context = createEditableEncomienda();
    $vehiculo = Vehiculo::query()->create([
        'placa' => 'XYZ789', 'marca' => 'Volvo', 'modelo' => 'FH',
        'tipo' => 'Camión', 'isActive' => true,
    ]);
    $transportista = Transportista::query()->create([
        'type_code' => '1', 'dni' => '44556677', 'licencia' => 'Q12345678',
        'name' => 'Chofer Prueba', 'tipo' => 'Interno', 'isActive' => true,
    ]);
    SucursalConfiguration::query()->create([
        'sucursal_id' => $context['origen']->id,
        'sucursal_destino_id' => $context['destino']->id,
        'vehiculo_id' => $vehiculo->id, 'transportista_id' => $transportista->id,
        'date_config' => now()->toDateString(), 'isActive' => true,
    ]);
    $caja = Caja::query()->create([
        'user_id' => $context['user']->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    $this->seed(PermissionSeeder::class);
    $context['user']->update(['sucursal_id' => null]);
    $context['user']->assignRole('SuperAdmin');

    $response = $this->actingAs($context['user'])
        ->withSession([SucursalContext::SESSION_KEY => $context['origen']->id])
        ->post(route('encomiendas.store'), [
            'sucursal_id' => $context['origen']->id,
            'remitente_id' => $context['remitente']->id,
            'destinatario_id' => $context['destinatario']->id,
            'isHome' => false, 'isPickupHome' => false, 'isReturn' => false,
            'sucursal_dest_id' => $context['destino']->id,
            'paquetes' => [[
                'cantidad' => 5000, 'und_medida' => 'NIU',
                'description' => 'Carga de alto valor', 'peso' => 5000, 'amount' => 200,
            ]],
            'estado_pago' => 'PAGADO', 'metodo_pago' => 'Efectivo',
            'pin1' => '123', 'pin2' => '123',
        ]);

    $response->assertSessionHasNoErrors();
    $encomienda = Encomienda::query()->latest('id')->firstOrFail();

    expect((float) $encomienda->monto)->toBe(1000000.0)
        ->and((float) $encomienda->ticket->mtoImpVenta)->toBe(1000000.0)
        ->and((float) $caja->entries()->latest('id')->firstOrFail()->monto_entry)->toBe(1000000.0);
});
