<?php

use App\Models\Caja\Caja;
use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Configuration\SucursalConfiguration;
use App\Models\Configuration\Transportista;
use App\Models\Configuration\Vehiculo;
use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\Invoice;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Models\User;
use App\Services\InvoiceEmissionService;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{user: User, encomienda: Encomienda, origen: Sucursal, destino: Sucursal, facturacion: Customer}
 */
function createDocumentWorkflowContext(): array
{
    Company::query()->create([
        'ruc' => '20000000001', 'razonSocial' => 'Transportes Prueba SAC',
        'nombreComercial' => 'Transportes Prueba', 'address' => 'Av. Empresa 500',
        'sol_user' => 'MODDATOS', 'sol_pass' => 'MODDATOS', 'cert_path' => '',
        'production' => false,
    ]);
    $origen = Sucursal::query()->create([
        'code' => 'LIM', 'codeSunat' => '0000', 'serieFactura' => 'F001',
        'serieBoleta' => 'B001', 'serieGuiaRemision' => 'V001',
        'serieNotaCreditoFactura' => 'FC01', 'serieNotaCreditoBoleta' => 'BC01',
        'serieNotaDebitoFactura' => 'FD01', 'serieNotaDebitoBoleta' => 'BD01',
        'name' => 'Sucursal Lima', 'address' => 'Av. Lima 100',
        'ubigeo' => '150101', 'isActive' => true,
    ]);
    $destino = Sucursal::query()->create([
        'code' => 'AQP', 'codeSunat' => '0000', 'serieFactura' => 'F002',
        'serieBoleta' => 'B002', 'serieGuiaRemision' => 'V002',
        'serieNotaCreditoFactura' => 'FC02', 'serieNotaCreditoBoleta' => 'BC02',
        'serieNotaDebitoFactura' => 'FD02', 'serieNotaDebitoBoleta' => 'BD02',
        'name' => 'Sucursal Arequipa', 'address' => 'Av. Arequipa 200',
        'ubigeo' => '040101', 'isActive' => true,
    ]);
    $vehiculo = Vehiculo::query()->create([
        'placa' => 'ABC123', 'marca' => 'Volvo', 'modelo' => 'FH',
        'tipo' => 'Camión', 'isActive' => true,
    ]);
    $transportista = Transportista::query()->create([
        'type_code' => '1', 'dni' => '44556677', 'licencia' => 'Q12345678',
        'name' => 'Chofer Prueba', 'tipo' => 'Interno', 'isActive' => true,
    ]);
    SucursalConfiguration::query()->create([
        'sucursal_id' => $origen->id, 'sucursal_destino_id' => $destino->id,
        'vehiculo_id' => $vehiculo->id, 'transportista_id' => $transportista->id,
        'date_config' => now()->toDateString(), 'isActive' => true,
    ]);

    $user = User::factory()->create(['sucursal_id' => $origen->id]);
    $remitente = Customer::query()->create([
        'type_code' => '1', 'code' => '12345678', 'name' => 'Remitente',
        'address' => 'Jr. Remitente 100', 'isActive' => true,
    ]);
    $destinatario = Customer::query()->create([
        'type_code' => '1', 'code' => '87654321', 'name' => 'Destinatario',
        'address' => 'Jr. Destinatario 200', 'isActive' => true,
    ]);
    $facturacion = Customer::query()->create([
        'type_code' => '6', 'code' => '20123456789', 'name' => 'Cliente Factura SAC',
        'address' => 'Av. Cliente 300', 'isActive' => true,
    ]);
    $encomienda = Encomienda::query()->create([
        'code' => 'LIM-1001', 'user_id' => $user->id,
        'transportista_id' => $transportista->id, 'vehiculo_id' => $vehiculo->id,
        'customer_id' => $remitente->id, 'sucursal_id' => $origen->id,
        'customer_dest_id' => $destinatario->id, 'sucursal_dest_id' => $destino->id,
        'partida_direccion' => $origen->address, 'partida_ubigeo' => $origen->ubigeo,
        'llegada_direccion' => $destino->address, 'llegada_ubigeo' => $destino->ubigeo,
        'customer_fact_id' => $facturacion->id, 'cantidad' => 1, 'monto' => 50,
        'estado_pago' => 'PAGADO', 'tipo_pago' => 'Contado', 'metodo_pago' => 'Efectivo',
        'tipo_comprobante' => 'TICKET', 'estado_credito' => 'Cancelado',
        'estado_encomienda' => 'REGISTRADO', 'pin' => 456,
        'isHome' => true, 'isPickupHome' => false, 'isActive' => true,
    ]);
    $encomienda->paquetes()->create([
        'cantidad' => 1, 'und_medida' => 'NIU', 'description' => 'Caja',
        'peso' => '2.00', 'amount' => 50, 'sub_total' => 50,
    ]);
    $ticket = app(InvoiceEmissionService::class)->emitTicket($encomienda);
    $encomienda->update(['doc_ticket' => $ticket->id]);

    Caja::query()->create([
        'user_id' => $user->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    test()->seed(PermissionSeeder::class);
    $user->assignRole('Admin sucursal');

    return compact('user', 'encomienda', 'origen', 'destino', 'facturacion');
}

function invoiceWorkflowPayload(array $context): array
{
    return [
        'client_id' => $context['facturacion']->id,
        'sucursal_id' => $context['origen']->id,
        'encomienda_id' => $context['encomienda']->id,
        'tipoDoc' => '01', 'tipoOperacion' => '0101',
        'formaPago_tipo' => 'Credito', 'fecha_vencimiento' => now()->addDays(15)->toDateString(),
        'tipoMoneda' => 'PEN',
        'lines' => [[
            'descripcion' => 'Línea manipulada', 'unidad' => 'NIU',
            'cantidad' => 9, 'mtoPrecioUnitario' => 999,
        ]],
        'document_flow' => true,
    ];
}

it('muestra el modal con el ticket y preselecciona la guía domiciliaria', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);

    $response = $this->get(route('encomiendas.create', [
        'registered' => $context['encomienda']->id,
    ]));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('package/encomiendas/register')
        ->where('registeredEncomienda.id', $context['encomienda']->id)
        ->where('registeredEncomienda.isHome', true)
        ->where('registeredEncomienda.ticketId', $context['encomienda']->doc_ticket)
        ->where('registeredEncomienda.guideId', null)
        ->where('registeredEncomienda.invoiceId', null)
        ->where('registeredEncomienda.guideSelected', true)
        ->where('registeredEncomienda.invoiceSelected', 'none'));
});

it('valida y conserva las opciones pendientes al volver al modal', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);

    $this->get(route('encomiendas.create', [
        'registered' => $context['encomienda']->id,
        'guide' => '0',
        'invoice' => '03',
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('registeredEncomienda.guideSelected', false)
        ->where('registeredEncomienda.invoiceSelected', '03'));

    $this->get(route('encomiendas.create', [
        'registered' => $context['encomienda']->id,
        'guide' => 'invalid',
        'invoice' => '09',
    ]))->assertSessionHasErrors(['guide', 'invoice']);
});

it('crea la guía una sola vez y continúa al comprobante seleccionado', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);
    $payload = [
        'encomienda_id' => $context['encomienda']->id,
        'sucursal_id' => $context['origen']->id,
        'codTraslado' => '01', 'modTraslado' => '02',
        'document_flow' => true, 'next_invoice' => '03',
    ];

    $response = $this->post(route('facturacion.despatches.store'), $payload);

    $response->assertRedirect(route('facturacion.invoices.create', [
        'encomienda_id' => $context['encomienda']->id,
        'tipo_doc' => '03',
        'document_flow' => 1,
    ]));
    expect($context['encomienda']->refresh()->doc_guia)->not->toBeNull();
    expect(Despatche::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(1);

    $this->post(route('facturacion.despatches.store'), $payload)
        ->assertSessionHasErrors('encomienda_id');
    expect(Despatche::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(1);
});

it('crea solo la guía y vuelve al registro limpio', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);
    $context['encomienda']->paquetes()->create([
        'cantidad' => 2, 'und_medida' => 'NIU', 'description' => 'Segundo paquete',
        'peso' => '3.50', 'amount' => 10, 'sub_total' => 20,
    ]);

    $this->post(route('facturacion.despatches.store'), [
        'encomienda_id' => $context['encomienda']->id,
        'sucursal_id' => $context['origen']->id,
        'codTraslado' => '01',
        'modTraslado' => '02',
        'pesoTotal' => '999',
        'document_flow' => true,
    ])->assertRedirect(route('encomiendas.create'));

    expect($context['encomienda']->refresh()->doc_guia)->not->toBeNull()
        ->and($context['encomienda']->doc_factura)->toBeNull()
        ->and((float) Despatche::query()->where('encomienda_id', $context['encomienda']->id)->value('pesoTotal'))->toBe(5.5);
});

it('crea el comprobante una sola vez usando los importes de la encomienda', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);
    $payload = invoiceWorkflowPayload($context);

    $response = $this->post(route('facturacion.invoices.store'), $payload);

    $response->assertRedirect(route('encomiendas.create'));
    $invoice = Invoice::query()->where('encomienda_id', $context['encomienda']->id)->firstOrFail();
    expect((float) $invoice->mtoImpVenta)->toBe(50.0);
    expect((float) $invoice->details()->firstOrFail()->mtoPrecioUnitario)->toBe(50.0);
    expect($invoice->formaPago_tipo)->toBe('Credito')
        ->and($invoice->fecha_vencimiento?->toDateString())->toBe(now()->addDays(15)->toDateString());
    expect($context['encomienda']->refresh()->doc_factura)->toBe($invoice->id);

    $this->post(route('facturacion.invoices.store'), $payload)
        ->assertSessionHasErrors('encomienda_id');
    expect(Invoice::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(1);
});

it('exige vencimiento para crédito y restringe la detracción a montos desde cuatrocientos soles', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);
    $payload = invoiceWorkflowPayload($context);
    unset($payload['fecha_vencimiento']);

    $this->post(route('facturacion.invoices.store'), $payload)
        ->assertSessionHasErrors('fecha_vencimiento');

    $payload['fecha_vencimiento'] = now()->addDays(15)->toDateString();
    $payload['tipoOperacion'] = '1001';

    $this->post(route('facturacion.invoices.store'), $payload)
        ->assertSessionHasErrors('tipoOperacion');
    expect(Invoice::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(0);
});

it('aplica detracción automáticamente a una factura desde cuatrocientos soles', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);
    $context['encomienda']->paquetes()->update([
        'amount' => 500,
        'sub_total' => 500,
    ]);
    $context['encomienda']->update(['monto' => 500]);
    $payload = invoiceWorkflowPayload($context);
    $payload['tipoOperacion'] = '0101';
    $payload['client_phone'] = '987654321';

    $this->post(route('facturacion.invoices.store'), $payload)
        ->assertRedirect(route('encomiendas.create'));

    $invoice = Invoice::query()->where('encomienda_id', $context['encomienda']->id)->firstOrFail();

    expect($invoice->tipoOperacion)->toBe('1001')
        ->and((float) $invoice->mtoImpVenta)->toBe(500.0)
        ->and((float) $invoice->setMount)->toBe(20.0)
        ->and($context['facturacion']->refresh()->phone)->toBe('987654321');
});

it('crea solo una boleta y exige RUC cuando se selecciona factura', function () {
    $context = createDocumentWorkflowContext();
    $this->actingAs($context['user']);
    $dniCustomer = Customer::query()->create([
        'type_code' => '1', 'code' => '11223344', 'name' => 'Cliente DNI',
        'address' => 'Av. Sin RUC 100', 'isActive' => true,
    ]);
    $invalidPayload = invoiceWorkflowPayload($context);
    $invalidPayload['client_id'] = $dniCustomer->id;

    $this->post(route('facturacion.invoices.store'), $invalidPayload)
        ->assertSessionHasErrors('client_id');
    expect(Invoice::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(0);

    $payload = invoiceWorkflowPayload($context);
    $payload['tipoDoc'] = '03';

    $this->post(route('facturacion.invoices.store'), $payload)
        ->assertRedirect(route('encomiendas.create'));

    expect(Invoice::query()->where('encomienda_id', $context['encomienda']->id)->value('tipoDoc'))
        ->toBe('03');
});

it('oculta encomiendas de otra sucursal durante el flujo documental', function () {
    $context = createDocumentWorkflowContext();
    $otherUser = User::factory()->create(['sucursal_id' => $context['destino']->id]);
    Caja::query()->create([
        'user_id' => $otherUser->id, 'monto_apertura' => 0,
        'monto_cierre' => 0, 'isActive' => true,
    ]);
    $otherUser->assignRole('Admin sucursal');
    $this->actingAs($otherUser);

    $this->get(route('facturacion.invoices.create', [
        'encomienda_id' => $context['encomienda']->id,
        'document_flow' => 1,
    ]))->assertInertia(fn (Assert $page) => $page
        ->component('facturacion/comprobantes/create')
        ->where('prefillEncomienda', null));

    $this->post(route('facturacion.invoices.store'), invoiceWorkflowPayload($context))
        ->assertNotFound();
    expect(Invoice::query()->where('encomienda_id', $context['encomienda']->id)->count())->toBe(0);
});
