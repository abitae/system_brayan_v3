<?php

namespace App\Services;

use App\Models\Caja\Caja;
use App\Models\Caja\EntryCaja;
use App\Models\Caja\ExitCaja;
use App\Models\Configuration\Sucursal;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cobro de encomiendas a contra-entrega o crédito (Fase 6): aplica el descuento
 * opcional, registra el ingreso en caja de forma idempotente y actualiza los
 * datos de facturación de la encomienda. Reutilizado por Entrega en agencia,
 * Domicilio y Cuentas por cobrar. La emisión del comprobante SUNAT se resuelve
 * aparte con emitInvoiceIfNeeded, fuera de la transacción con lockForUpdate.
 */
class EncomiendaCobroService
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly InvoiceEmissionService $invoiceService,
    ) {}

    public function applyPayment(
        Encomienda $encomienda,
        Caja $caja,
        Customer $facturacion,
        string $tipoComprobante,
        string $metodoPago,
        ?float $montoDescuento,
        ?string $motivoDescuento,
    ): void {
        if ($montoDescuento !== null && $montoDescuento > 0) {
            if ($tipoComprobante !== 'TICKET') {
                throw ValidationException::withMessages([
                    'monto_descuento' => 'El descuento solo está disponible para comprobantes Ticket.',
                ]);
            }

            if ($montoDescuento >= (float) $encomienda->monto) {
                throw ValidationException::withMessages([
                    'monto_descuento' => 'El descuento debe ser menor al monto de la encomienda.',
                ]);
            }

            if (blank($motivoDescuento)) {
                throw ValidationException::withMessages([
                    'motivo_descuento' => 'Debe indicar el motivo del descuento.',
                ]);
            }

            $this->applyDiscount($encomienda, $caja, $tipoComprobante, $metodoPago, $montoDescuento, $motivoDescuento);
        }

        $encomienda->update([
            'customer_fact_id' => $facturacion->id,
            'tipo_comprobante' => $tipoComprobante,
            'estado_pago' => 'PAGADO',
            'metodo_pago' => $metodoPago,
            'estado_credito' => 'Cancelado',
        ]);

        $this->ensureEntry($encomienda, $caja, $metodoPago);
    }

    private function applyDiscount(
        Encomienda $encomienda,
        Caja $caja,
        string $tipoComprobante,
        string $metodoPago,
        float $montoDescuento,
        ?string $motivoDescuento,
    ): void {
        $encomienda->update([
            'monto_descuento' => $montoDescuento,
            'motivo_descuento' => $motivoDescuento,
        ]);

        $encomienda->loadMissing('ticket');
        $encomienda->ticket?->update([
            'monto_descuento' => $montoDescuento,
            'motivo_descuento' => $motivoDescuento,
        ]);

        $description = "DESCUENTO {$tipoComprobante}";

        $exit = ExitCaja::query()
            ->where('caja_id', $caja->id)
            ->where('tipo_exit', $encomienda->code)
            ->where('description', $description)
            ->first();

        if ($exit) {
            $exit->update(['monto_exit' => $montoDescuento, 'metodo_pago' => $metodoPago]);

            return;
        }

        $this->cajaService->exit($caja, $montoDescuento, $description, $metodoPago, $encomienda->code);
    }

    /**
     * Idempotente: si ya existe un ingreso "COBRO {tipo}" para esta encomienda en
     * la caja indicada (p. ej. por un reintento tras un error de red), no duplica.
     */
    private function ensureEntry(Encomienda $encomienda, Caja $caja, string $metodoPago): void
    {
        $description = "COBRO {$encomienda->tipo_comprobante}";

        $exists = EntryCaja::query()
            ->where('caja_id', $caja->id)
            ->where('tipo_entry', $encomienda->code)
            ->where('description', $description)
            ->exists();

        if ($exists) {
            return;
        }

        $this->cajaService->entry($caja, (float) $encomienda->monto, $description, $metodoPago, $encomienda->code);
    }

    /**
     * Emite Boleta/Factura si el comprobante ya no es TICKET y aún no existe una
     * Invoice asociada. Debe invocarse después de confirmar la transacción de cobro.
     */
    public function emitInvoiceIfNeeded(Encomienda $encomienda, Sucursal $sucursal): void
    {
        if ($encomienda->tipo_comprobante === 'TICKET') {
            return;
        }

        DB::transaction(function () use ($encomienda, $sucursal): void {
            $locked = Encomienda::query()->whereKey($encomienda->id)->lockForUpdate()->firstOrFail();

            if ($locked->invoice()->exists()) {
                return;
            }

            $locked->load(['paquetes', 'facturacion']);
            $lines = $locked->paquetes->map(fn ($paquete): array => [
                'descripcion' => $paquete->description,
                'unidad' => $paquete->und_medida,
                'cantidad' => (float) $paquete->cantidad,
                'mtoPrecioUnitario' => (float) $paquete->amount,
            ])->all();

            $invoice = $this->invoiceService->emitInvoice(
                client: $locked->facturacion,
                sucursal: $sucursal,
                tipoDoc: $locked->tipo_comprobante === 'FACTURA' ? '01' : '03',
                tipoOperacion: '0101',
                lines: $lines,
                formaPagoTipo: 'Contado',
                encomienda: $locked,
                observacion: $locked->observation,
            );

            $locked->update(['doc_factura' => $invoice->id]);
        });
    }
}
