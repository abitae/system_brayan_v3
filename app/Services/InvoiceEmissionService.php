<?php

namespace App\Services;

use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\InvoiceDetail;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\SunatMotivoNota;
use App\Models\Facturacion\Ticket;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Support\IgvCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Luecano\NumeroALetras\NumeroALetras;

/**
 * Capa base de emisión de comprobantes (Fase 4): persiste Ticket/Invoice/Note/Despatche
 * localmente con estado "Pendiente", calculando IGV, detracción y correlativos.
 * No genera XML ni se comunica con SUNAT — eso corresponde a la fase de integración
 * Greenter. El módulo de Encomiendas debe llamar a estos métodos para emitir sus
 * comprobantes automáticamente al registrar/cobrar un envío.
 */
class InvoiceEmissionService
{
    public function __construct(private readonly IgvCalculator $igv) {}

    /**
     * Emite el ticket interno de una encomienda (siempre se genera, no es SUNAT).
     */
    public function emitTicket(Encomienda $encomienda): Ticket
    {
        return DB::transaction(function () use ($encomienda) {
            $encomienda->loadMissing('paquetes');
            $company = Company::query()->firstOrFail();
            $montoTotal = round((float) $encomienda->paquetes->sum('sub_total'), 2);
            $split = $this->igv->splitFromTotal($montoTotal);

            $ticket = Ticket::query()->create([
                'encomienda_id' => $encomienda->id,
                'tipoDoc' => 'TICKET',
                'tipoOperacion' => 'TICKET',
                'serie' => $encomienda->code,
                'correlativo' => $this->nextCorrelativo(Ticket::class, 'TICKET', $encomienda->code),
                'fechaEmision' => now()->toDateTimeString(),
                'formaPago_moneda' => 'PEN',
                'formaPago_tipo' => $encomienda->tipo_pago,
                'tipoMoneda' => 'PEN',
                'company_id' => $company->id,
                'client_id' => $encomienda->customer_id,
                'mtoOperGravadas' => $split['base'],
                'mtoIGV' => $split['igv'],
                'totalImpuestos' => $split['igv'],
                'valorVenta' => $split['base'],
                'subTotal' => $montoTotal,
                'mtoImpVenta' => $montoTotal,
            ]);

            foreach ($encomienda->paquetes as $paquete) {
                $ticket->details()->create([
                    'tipAfeIgv' => '10',
                    'codProducto' => (string) $paquete->id,
                    'unidad' => $paquete->und_medida,
                    'descripcion' => 'SERVICIO DE TRASLADO '.$paquete->description,
                    'cantidad' => $paquete->cantidad,
                    'porcentajeIgv' => 18,
                    ...$this->igv->lineFromUnitPrice((float) $paquete->amount, (float) $paquete->cantidad),
                ]);
            }

            return $ticket;
        });
    }

    /**
     * Sincroniza el ticket interno después de editar una encomienda pendiente.
     */
    public function syncTicket(Encomienda $encomienda): Ticket
    {
        return DB::transaction(function () use ($encomienda): Ticket {
            $encomienda->unsetRelation('paquetes');
            $encomienda->load('paquetes');

            $ticket = $encomienda->ticket()->lockForUpdate()->firstOrFail();
            $montoTotal = round((float) $encomienda->paquetes->sum('sub_total'), 2);
            $split = $this->igv->splitFromTotal($montoTotal);

            $ticket->update([
                'formaPago_tipo' => $encomienda->tipo_pago,
                'client_id' => $encomienda->customer_id,
                'mtoOperGravadas' => $split['base'],
                'mtoIGV' => $split['igv'],
                'totalImpuestos' => $split['igv'],
                'valorVenta' => $split['base'],
                'subTotal' => $montoTotal,
                'mtoImpVenta' => $montoTotal,
            ]);

            $ticket->details()->delete();

            foreach ($encomienda->paquetes as $paquete) {
                $ticket->details()->create([
                    'tipAfeIgv' => '10',
                    'codProducto' => (string) $paquete->id,
                    'unidad' => $paquete->und_medida,
                    'descripcion' => 'SERVICIO DE TRASLADO '.$paquete->description,
                    'cantidad' => $paquete->cantidad,
                    'porcentajeIgv' => 18,
                    ...$this->igv->lineFromUnitPrice((float) $paquete->amount, (float) $paquete->cantidad),
                ]);
            }

            return $ticket->refresh();
        });
    }

    /**
     * Emite una Boleta (03) o Factura (01) a partir de un cliente y líneas de detalle.
     * Factura exige cliente con RUC y aplica automáticamente detracción (1001) desde S/400;
     * Boleta no admite detracción. Lanza InvalidArgumentException si no se cumplen estas reglas.
     *
     * @param  array<int, array{descripcion: string, unidad: string, cantidad: float, mtoPrecioUnitario: float, codProducto?: string|null}>  $lines
     */
    public function emitInvoice(
        Customer $client,
        Sucursal $sucursal,
        string $tipoDoc,
        string $tipoOperacion,
        array $lines,
        string $formaPagoTipo,
        ?string $fechaVencimiento = null,
        string $tipoMoneda = 'PEN',
        ?Encomienda $encomienda = null,
        ?string $observacion = null,
        ?string $docAdjunto = null,
        ?string $docAdjuntoType = null,
    ): Invoice {
        if (! in_array($tipoDoc, ['01', '03'], true)) {
            throw new InvalidArgumentException('tipoDoc debe ser 01 (Factura) o 03 (Boleta).');
        }

        if ($tipoDoc === '01' && $client->type_code !== '6') {
            throw new InvalidArgumentException('Una Factura requiere un cliente con RUC.');
        }

        if ($tipoDoc === '03' && $tipoOperacion === '1001') {
            throw new InvalidArgumentException('Una Boleta no admite operaciones sujetas a detracción.');
        }

        if ($lines === []) {
            throw new InvalidArgumentException('Debe registrar al menos una línea de detalle.');
        }

        $montoTotal = round(array_sum(array_map(
            fn (array $line): float => (float) $line['mtoPrecioUnitario'] * (float) $line['cantidad'],
            $lines,
        )), 2);

        if ($tipoOperacion === '1001' && ! $this->igv->requiresDetraccion($montoTotal)) {
            throw new InvalidArgumentException('El monto total no alcanza el mínimo para detracción (S/ '.IgvCalculator::DETRACCION_MIN_AMOUNT.').');
        }

        if ($tipoDoc === '01' && $this->igv->requiresDetraccion($montoTotal)) {
            $tipoOperacion = '1001';
        }

        if ($formaPagoTipo === 'Credito' && $fechaVencimiento === null) {
            throw new InvalidArgumentException('El pago a crédito requiere una fecha de vencimiento.');
        }

        return DB::transaction(function () use ($client, $sucursal, $tipoDoc, $tipoOperacion, $lines, $formaPagoTipo, $fechaVencimiento, $tipoMoneda, $encomienda, $observacion, $docAdjunto, $docAdjuntoType, $montoTotal) {
            $company = Company::query()->firstOrFail();
            $split = $this->igv->splitFromTotal($montoTotal);
            $serie = $tipoDoc === '01' ? $sucursal->serieFactura : $sucursal->serieBoleta;
            $montoLetras = (new NumeroALetras)->toInvoice($montoTotal, 2, 'SOLES');
            $legends = [['code' => '1000', 'value' => $montoLetras]];

            $data = [
                'encomienda_id' => $encomienda?->id,
                'sucursal_id' => $sucursal->id,
                'company_id' => $company->id,
                'client_id' => $client->id,
                'tipoDoc' => $tipoDoc,
                'tipoOperacion' => $tipoOperacion,
                'serie' => $serie,
                'correlativo' => $this->nextCorrelativo(Invoice::class, $tipoDoc, $serie),
                'fechaEmision' => now()->toDateTimeString(),
                'formaPago_moneda' => $tipoMoneda,
                'formaPago_tipo' => $formaPagoTipo,
                'fecha_vencimiento' => $formaPagoTipo === 'Credito' ? $fechaVencimiento : null,
                'tipoMoneda' => $tipoMoneda,
                'mtoOperGravadas' => $split['base'],
                'mtoIGV' => $split['igv'],
                'totalImpuestos' => $split['igv'],
                'valorVenta' => $split['base'],
                'subTotal' => $montoTotal,
                'mtoImpVenta' => $montoTotal,
                'monto_letras' => $montoLetras,
                'observacion' => $observacion,
                'docAdjunto' => $docAdjunto,
                'docAdjunto_type' => $docAdjuntoType,
                'estado' => 'Pendiente',
            ];

            if ($tipoOperacion === '1001') {
                $data['codBienDetraccion'] = '027';
                $data['codMedioPago'] = '001';
                $data['ctaBanco'] = $company->ctaBanco;
                $data['setPercent'] = 4;
                $data['setMount'] = $this->igv->detraccionMonto($montoTotal);
                $legends[] = ['code' => '2006', 'value' => 'Leyenda "Operación sujeta a detracción"'];
            }

            $data['legends'] = $legends;

            $invoice = Invoice::query()->create($data);

            foreach ($lines as $line) {
                $invoice->details()->create([
                    'tipAfeIgv' => '10',
                    'codProducto' => $line['codProducto'] ?? '',
                    'unidad' => $line['unidad'],
                    'descripcion' => $line['descripcion'],
                    'cantidad' => $line['cantidad'],
                    'porcentajeIgv' => 18,
                    ...$this->igv->lineFromUnitPrice((float) $line['mtoPrecioUnitario'], (float) $line['cantidad']),
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Emite una Nota de Crédito referenciando una Invoice existente. Si no se
     * indican líneas, copia las de la Invoice afectada (nota total).
     *
     * @param  array<int, array{descripcion: string, unidad: string, cantidad: float, mtoPrecioUnitario: float, codProducto?: string|null}>|null  $lines
     */
    public function emitNote(Invoice $invoice, Sucursal $sucursal, string $codMotivo, ?array $lines = null): Note
    {
        $motivo = SunatMotivoNota::query()->find($codMotivo);

        if (! $motivo) {
            throw new InvalidArgumentException("El motivo {$codMotivo} no existe en el catálogo SUNAT (sunat_09).");
        }

        if ($lines === null) {
            $lines = InvoiceDetail::query()
                ->where('invoice_id', $invoice->id)
                ->get()
                ->map(fn (InvoiceDetail $detail): array => [
                    'descripcion' => $detail->descripcion,
                    'unidad' => $detail->unidad,
                    'cantidad' => (float) $detail->cantidad,
                    'mtoPrecioUnitario' => (float) $detail->mtoPrecioUnitario,
                    'codProducto' => $detail->codProducto,
                ])
                ->all();
        }

        if ($lines === []) {
            throw new InvalidArgumentException('Debe registrar al menos una línea de detalle.');
        }

        return DB::transaction(function () use ($invoice, $sucursal, $codMotivo, $motivo, $lines) {
            $company = Company::query()->firstOrFail();
            $montoTotal = round(array_sum(array_map(
                fn (array $line): float => (float) $line['mtoPrecioUnitario'] * (float) $line['cantidad'],
                $lines,
            )), 2);
            $split = $this->igv->splitFromTotal($montoTotal);
            $serie = $invoice->tipoDoc === '01' ? $sucursal->serieNotaCreditoFactura : $sucursal->serieNotaCreditoBoleta;
            $montoLetras = (new NumeroALetras)->toInvoice($montoTotal, 2, 'SOLES');

            $note = Note::query()->create([
                'company_id' => $company->id,
                'customer_id' => $invoice->client_id,
                'sucursal_id' => $sucursal->id,
                'ublVersion' => '2.1',
                'tipoDoc' => '07',
                'serie' => $serie,
                'correlativo' => $this->nextCorrelativo(Note::class, '07', $serie),
                'fechaEmision' => now()->toDateString(),
                'tipoDocAfectado' => $invoice->tipoDoc,
                'numDocfectado' => "{$invoice->serie}-{$invoice->correlativo}",
                'codMotivo' => $codMotivo,
                'desMotivo' => $motivo->descripcion,
                'tipoMoneda' => $invoice->tipoMoneda,
                'mtoOperGravadas' => $split['base'],
                'mtoIGV' => $split['igv'],
                'totalImpuestos' => $split['igv'],
                'mtoImpVenta' => $montoTotal,
                'monto_letras' => $montoLetras,
                'legends' => [['code' => '1000', 'value' => $montoLetras]],
                'estado' => 'Pendiente',
            ]);

            foreach ($lines as $line) {
                $note->details()->create([
                    'tipAfeIgv' => '10',
                    'codProducto' => $line['codProducto'] ?? '',
                    'unidad' => $line['unidad'],
                    'descripcion' => $line['descripcion'],
                    'cantidad' => $line['cantidad'],
                    'porcentajeIgv' => 18,
                    ...$this->igv->lineFromUnitPrice((float) $line['mtoPrecioUnitario'], (float) $line['cantidad']),
                ]);
            }

            return $note;
        });
    }

    /**
     * Emite la Guía de Remisión Transportista (31) de una encomienda. Remitente,
     * destinatario, direcciones y peso se derivan de la encomienda; $overrides
     * permite corregir datos de chofer/vehículo/traslado antes de guardar.
     *
     * @param  array{chofer_tipoDoc?: string, chofer_nroDoc?: string, chofer_licencia?: string, chofer_nombres?: string, chofer_apellidos?: string, vehiculo_placa?: string, pesoTotal?: string, undPesoTotal?: string, llegada_ubigueo?: string, llegada_direccion?: string, partida_ubigueo?: string, partida_direccion?: string, fecTraslado?: string}  $overrides
     */
    public function emitDespatche(
        Encomienda $encomienda,
        Sucursal $sucursal,
        string $codTraslado,
        string $modTraslado,
        array $overrides = [],
    ): Despatche {
        return DB::transaction(function () use ($encomienda, $sucursal, $codTraslado, $modTraslado, $overrides) {
            $encomienda->loadMissing([
                'paquetes', 'remitente', 'destinatario', 'transportista', 'vehiculo',
                'sucursalRemitente', 'sucursalDestinatario',
            ]);

            $company = Company::query()->firstOrFail();
            $montoTotal = round((float) $encomienda->paquetes->sum('sub_total'), 2);
            $split = $this->igv->splitFromTotal($montoTotal);
            $montoLetras = (new NumeroALetras)->toInvoice($montoTotal, 2, 'SOLES');
            $serie = $sucursal->serieGuiaRemision;

            $despatche = Despatche::query()->create(array_merge([
                'encomienda_id' => $encomienda->id,
                'tipoDoc' => '31',
                'serie' => $serie,
                'correlativo' => $this->nextCorrelativo(Despatche::class, '31', $serie),
                'fechaEmision' => now()->toDateTimeString(),
                'company_id' => $company->id,
                'flete_id' => $encomienda->remitente->id,
                'remitente_id' => $encomienda->remitente->id,
                'destinatario_id' => $encomienda->destinatario->id,
                'codTraslado' => $codTraslado,
                'modTraslado' => $modTraslado,
                'docsTraslado' => $encomienda->docsTraslado,
                'fecTraslado' => now()->toDateString(),
                'pesoTotal' => (string) round($encomienda->paquetes->sum(
                    fn ($paquete): float => (float) $paquete->peso,
                ), 3),
                'undPesoTotal' => 'KGM',
                'llegada_ubigueo' => $encomienda->llegada_ubigeo ?? $encomienda->sucursalDestinatario->ubigeo,
                'llegada_direccion' => $encomienda->llegada_direccion ?? $encomienda->sucursalDestinatario->address,
                'partida_ubigueo' => $encomienda->partida_ubigeo ?? $encomienda->sucursalRemitente->ubigeo,
                'partida_direccion' => $encomienda->partida_direccion ?? $encomienda->sucursalRemitente->address,
                'chofer_tipoDoc' => $encomienda->transportista->type_code ?? null,
                'chofer_nroDoc' => $encomienda->transportista->dni ?? null,
                'chofer_licencia' => $encomienda->transportista->licencia ?? null,
                'chofer_nombres' => $encomienda->transportista->name ?? null,
                'chofer_apellidos' => $encomienda->transportista->name ?? null,
                'vehiculo_placa' => $encomienda->vehiculo->placa ?? null,
                'monto_letras' => $montoLetras,
                'setPercent' => 4,
                'setMount' => $this->igv->detraccionMonto($montoTotal),
                'mtoIGV' => $split['igv'],
                'valorVenta' => $split['base'],
                'mtoImpVenta' => $montoTotal,
                'estado' => 'Pendiente',
            ], $overrides));

            foreach ($encomienda->paquetes as $paquete) {
                $despatche->details()->create([
                    'tipAfeIgv' => '10',
                    'codProducto' => (string) $paquete->id,
                    'unidad' => $paquete->und_medida,
                    'descripcion' => 'SERVICIO TRASLADO '.$paquete->description,
                    'cantidad' => $paquete->cantidad,
                    'porcentajeIgv' => 18,
                    ...$this->igv->lineFromUnitPrice((float) $paquete->amount, (float) $paquete->cantidad),
                ]);
            }

            return $despatche;
        });
    }

    /**
     * Siguiente correlativo (8 dígitos, con ceros a la izquierda) para un tipo de
     * documento + serie, bloqueando las filas existentes para evitar duplicados
     * ante emisiones concurrentes. Debe invocarse dentro de una transacción.
     *
     * @param  class-string<Model>  $modelClass
     */
    private function nextCorrelativo(string $modelClass, string $tipoDoc, string $serie): string
    {
        $last = $modelClass::query()
            ->where('tipoDoc', $tipoDoc)
            ->where('serie', $serie)
            ->lockForUpdate()
            ->max('correlativo');

        return str_pad((string) ((int) $last + 1), 8, '0', STR_PAD_LEFT);
    }
}
