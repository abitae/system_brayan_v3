<?php

namespace Database\Seeders;

use App\Models\Caja\Caja;
use App\Models\Configuration\Transportista;
use App\Models\Configuration\Vehiculo;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Models\Package\Manifiesto;
use App\Models\User;
use App\Services\CajaService;
use App\Services\InvoiceEmissionService;
use Database\Seeders\Concerns\ResolvesDemoSucursales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoEncomiendaSeeder extends Seeder
{
    use ResolvesDemoSucursales;

    public function run(): void
    {
        if (Encomienda::query()->exists()) {
            return;
        }

        [$lima, $arequipa] = $this->demoSucursales();
        $vehiculo = Vehiculo::query()->where('placa', 'ABC-123')->firstOrFail();
        $transportista = Transportista::query()->where('dni', '41234567')->firstOrFail();
        $userLima = User::query()->where('email', 'admin.lima@brayanbrush.pe')->firstOrFail();

        $customers = Customer::query()->orderBy('id')->take(6)->get()->values();
        [$remitenteA, $destinatarioA, $facturacionA, $remitenteB, $destinatarioB, $remitenteC] = [
            $customers[0], $customers[1], $customers[2], $customers[3], $customers[4], $customers[5],
        ];

        $cajaService = app(CajaService::class);
        $invoiceService = app(InvoiceEmissionService::class);

        $caja = Caja::query()->create([
            'user_id' => $userLima->id,
            'monto_apertura' => 200,
            'monto_cierre' => 0,
            'isActive' => true,
        ]);

        $encomiendaA = DB::transaction(function () use (
            $lima, $arequipa, $vehiculo, $transportista, $userLima,
            $remitenteA, $destinatarioA, $facturacionA, $caja, $cajaService, $invoiceService,
        ): Encomienda {
            $paquetes = [
                ['cantidad' => 2.0, 'und_medida' => 'NIU', 'description' => 'Cajas de ropa', 'peso' => '8', 'amount' => 45.00, 'sub_total' => 90.00],
                ['cantidad' => 1.0, 'und_medida' => 'NIU', 'description' => 'Caja de electrodomésticos', 'peso' => '12', 'amount' => 60.00, 'sub_total' => 60.00],
            ];
            $monto = round(array_sum(array_column($paquetes, 'sub_total')), 2);

            $encomienda = Encomienda::query()->create([
                'code' => "{$lima->code}-{$userLima->id}1",
                'user_id' => $userLima->id,
                'transportista_id' => $transportista->id,
                'vehiculo_id' => $vehiculo->id,
                'customer_id' => $remitenteA->id,
                'sucursal_id' => $lima->id,
                'customer_dest_id' => $destinatarioA->id,
                'sucursal_dest_id' => $arequipa->id,
                'partida_direccion' => $lima->address,
                'partida_ubigeo' => $lima->ubigeo,
                'llegada_direccion' => $arequipa->address,
                'llegada_ubigeo' => $arequipa->ubigeo,
                'customer_fact_id' => $facturacionA->id,
                'cantidad' => array_sum(array_column($paquetes, 'cantidad')),
                'monto' => $monto,
                'fecha_creacion' => now()->subDays(5),
                'fecha_envio' => now()->subDays(4),
                'fecha_recepcion' => now()->subDays(3),
                'fecha_entrega' => now()->subDays(2),
                'estado_pago' => 'PAGADO',
                'tipo_pago' => 'Contado',
                'metodo_pago' => 'Efectivo',
                'tipo_comprobante' => 'BOLETA',
                'estado_credito' => 'Cancelado',
                'docsTraslado' => [],
                'estado_encomienda' => 'ENTREGADO',
                'pin' => 111,
                'isHome' => false,
                'isReturn' => false,
                'isTransbordo' => false,
                'isActive' => true,
            ]);

            foreach ($paquetes as $paquete) {
                $encomienda->paquetes()->create($paquete);
            }

            $cajaService->entry($caja, $monto, 'REGISTRO BOLETA', 'Efectivo', $encomienda->code);

            $ticket = $invoiceService->emitTicket($encomienda);

            $lines = array_map(fn (array $p): array => [
                'descripcion' => $p['description'],
                'unidad' => $p['und_medida'],
                'cantidad' => $p['cantidad'],
                'mtoPrecioUnitario' => $p['amount'],
            ], $paquetes);

            $invoice = $invoiceService->emitInvoice(
                client: $facturacionA,
                sucursal: $lima,
                tipoDoc: '03',
                tipoOperacion: '0101',
                lines: $lines,
                formaPagoTipo: 'Contado',
                encomienda: $encomienda,
            );

            $despatche = $invoiceService->emitDespatche($encomienda, $lima, '01', '02');

            $encomienda->update([
                'doc_ticket' => $ticket->id,
                'doc_factura' => $invoice->id,
                'doc_guia' => $despatche->id,
            ]);

            return $encomienda;
        });

        $encomiendaB = DB::transaction(function () use (
            $lima, $arequipa, $vehiculo, $transportista, $userLima,
            $remitenteB, $destinatarioB, $caja, $cajaService, $invoiceService,
        ): Encomienda {
            $paquetes = [
                ['cantidad' => 1.0, 'und_medida' => 'NIU', 'description' => 'Paquete de documentos', 'peso' => '2', 'amount' => 25.00, 'sub_total' => 25.00],
            ];
            $monto = round(array_sum(array_column($paquetes, 'sub_total')), 2);

            $encomienda = Encomienda::query()->create([
                'code' => "{$lima->code}-{$userLima->id}2",
                'user_id' => $userLima->id,
                'transportista_id' => $transportista->id,
                'vehiculo_id' => $vehiculo->id,
                'customer_id' => $remitenteB->id,
                'sucursal_id' => $lima->id,
                'customer_dest_id' => $destinatarioB->id,
                'sucursal_dest_id' => $arequipa->id,
                'partida_direccion' => $lima->address,
                'partida_ubigeo' => $lima->ubigeo,
                'llegada_direccion' => $arequipa->address,
                'llegada_ubigeo' => $arequipa->ubigeo,
                'customer_fact_id' => $remitenteB->id,
                'cantidad' => array_sum(array_column($paquetes, 'cantidad')),
                'monto' => $monto,
                'fecha_creacion' => now()->subDays(2),
                'fecha_envio' => now()->subDay(),
                'estado_pago' => 'PAGADO',
                'tipo_pago' => 'Contado',
                'metodo_pago' => 'Yape',
                'tipo_comprobante' => 'TICKET',
                'estado_credito' => 'Cancelado',
                'docsTraslado' => [],
                'estado_encomienda' => 'ENVIADO',
                'pin' => 222,
                'isHome' => false,
                'isReturn' => false,
                'isTransbordo' => false,
                'isActive' => true,
            ]);

            foreach ($paquetes as $paquete) {
                $encomienda->paquetes()->create($paquete);
            }

            $cajaService->entry($caja, $monto, 'REGISTRO TICKET', 'Yape', $encomienda->code);

            $ticket = $invoiceService->emitTicket($encomienda);
            $encomienda->update(['doc_ticket' => $ticket->id]);

            return $encomienda;
        });

        DB::transaction(function () use ($lima, $arequipa, $vehiculo, $transportista, $userLima, $remitenteC, $invoiceService): void {
            $paquetes = [
                ['cantidad' => 3.0, 'und_medida' => 'NIU', 'description' => 'Repuestos industriales', 'peso' => '15', 'amount' => 80.00, 'sub_total' => 240.00],
            ];
            $monto = round(array_sum(array_column($paquetes, 'sub_total')), 2);
            $destinatarioC = Customer::query()->orderBy('id')->skip(1)->firstOrFail();

            $encomienda = Encomienda::query()->create([
                'code' => "{$lima->code}-{$userLima->id}3",
                'user_id' => $userLima->id,
                'transportista_id' => $transportista->id,
                'vehiculo_id' => $vehiculo->id,
                'customer_id' => $remitenteC->id,
                'sucursal_id' => $lima->id,
                'customer_dest_id' => $destinatarioC->id,
                'sucursal_dest_id' => $arequipa->id,
                'partida_direccion' => $lima->address,
                'partida_ubigeo' => $lima->ubigeo,
                'llegada_direccion' => $arequipa->address,
                'llegada_ubigeo' => $arequipa->ubigeo,
                'customer_fact_id' => $destinatarioC->id,
                'cantidad' => array_sum(array_column($paquetes, 'cantidad')),
                'monto' => $monto,
                'fecha_creacion' => now()->subHours(6),
                'estado_pago' => 'CONTRA ENTREGA',
                'tipo_pago' => 'Credito',
                'metodo_pago' => 'Efectivo',
                'tipo_comprobante' => 'TICKET',
                'estado_credito' => 'Pendiente',
                'docsTraslado' => [],
                'estado_encomienda' => 'REGISTRADO',
                'pin' => 333,
                'isHome' => false,
                'isReturn' => false,
                'isTransbordo' => false,
                'isActive' => true,
            ]);

            foreach ($paquetes as $paquete) {
                $encomienda->paquetes()->create($paquete);
            }

            $ticket = $invoiceService->emitTicket($encomienda);
            $encomienda->update(['doc_ticket' => $ticket->id]);
        });

        Manifiesto::query()->create([
            'sucursal_id' => $lima->id,
            'sucursal_destino_id' => $arequipa->id,
            'ids' => [$encomiendaA->id, $encomiendaB->id],
        ]);
    }
}
