<?php

namespace App\Http\Controllers\Package;

use App\Exports\ReportEncomiendaExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Package\CobrarEncomiendaRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Services\CajaService;
use App\Services\EncomiendaCobroService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Cuentas por cobrar (RF-ENC-24 a 26): cobro de encomiendas a crédito
 * independientemente de su estado de entrega.
 */
class EncomiendaCobroController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly EncomiendaCobroService $cobroService,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);

        $caja = $this->cajaService->activeFor($user);

        if (! $caja) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Debe abrir caja para cobrar encomiendas.']);

            return to_route('caja.index');
        }

        return Inertia::render('package/encomiendas/cobrar', [
            'encomiendas' => $this->filteredQuery($request)->latest('fecha_creacion')->paginate(20)->withQueryString(),
            'sucursales' => $isGlobalAdmin ? Sucursal::query()->where('isActive', true)->get() : [],
            'isGlobalAdmin' => $isGlobalAdmin,
            'metodosPago' => CajaService::METODOS_PAGO,
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'fecha_ini' => (string) $request->query('fecha_ini', ''),
                'fecha_fin' => (string) $request->query('fecha_fin', ''),
                'sucursal_id' => (string) $request->query('sucursal_id', ''),
                'estado_encomienda' => (string) $request->query('estado_encomienda', ''),
                'estado_credito' => (string) $request->query('estado_credito', 'Pendiente'),
                'metodo_pago' => (string) $request->query('metodo_pago', ''),
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $encomiendas = $this->filteredQuery($request)->latest('fecha_creacion')->get();

        return Excel::download(
            new ReportEncomiendaExport($encomiendas),
            'cuentas-por-cobrar-'.now()->format('Ymd_His').'.xlsx',
        );
    }

    /**
     * @return Builder<Encomienda>
     */
    private function filteredQuery(Request $request): Builder
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);

        $search = (string) $request->query('search', '');
        $fechaIni = (string) $request->query('fecha_ini', '');
        $fechaFin = (string) $request->query('fecha_fin', '');
        $sucursalId = (string) $request->query('sucursal_id', '');
        $estadoEncomienda = (string) $request->query('estado_encomienda', '');
        $estadoCredito = (string) $request->query('estado_credito', 'Pendiente');
        $metodoPago = (string) $request->query('metodo_pago', '');

        $query = Encomienda::query()
            ->with(['remitente', 'destinatario', 'facturacion', 'sucursalRemitente', 'paquetes'])
            ->where('tipo_pago', 'Credito');

        if (! $isGlobalAdmin) {
            $query->where('sucursal_id', $user->sucursal_id);
        } elseif ($sucursalId !== '') {
            $query->where('sucursal_id', (int) $sucursalId);
        }

        $query->when($search !== '', function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        });

        $query->when($fechaIni !== '' && $fechaFin !== '', fn ($q) => $q->whereBetween('fecha_creacion', [
            "{$fechaIni} 00:00:00",
            "{$fechaFin} 23:59:59",
        ]));
        $query->when($estadoEncomienda !== '', fn ($q) => $q->where('estado_encomienda', $estadoEncomienda));
        $query->when($estadoCredito !== '', fn ($q) => $q->where('estado_credito', $estadoCredito));
        $query->when($metodoPago !== '', fn ($q) => $q->where('metodo_pago', $metodoPago));

        return $query;
    }

    public function store(CobrarEncomiendaRequest $request, Encomienda $encomienda): RedirectResponse
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);

        abort_unless($isGlobalAdmin || $encomienda->sucursal_id === $user->sucursal_id, 403);

        $caja = $this->cajaService->activeFor($user);

        if (! $caja) {
            throw ValidationException::withMessages(['caja' => 'Debe abrir caja para cobrar encomiendas.']);
        }

        $facturacion = Customer::query()->findOrFail((int) $request->validated('customer_fact_id'));
        $tipoComprobante = (string) $request->validated('tipo_comprobante');
        $metodoPago = (string) $request->validated('metodo_pago');

        if ($tipoComprobante === 'FACTURA' && $facturacion->type_code !== '6') {
            throw ValidationException::withMessages([
                'customer_fact_id' => 'Una Factura requiere un cliente de facturación con RUC.',
            ]);
        }

        if ($facturacion->id !== $encomienda->customer_fact_id) {
            $facturacion->update([
                'address' => $request->validated('customer_fact_address') ?? $facturacion->address,
                'phone' => $request->validated('customer_fact_phone') ?? $facturacion->phone,
            ]);
        }

        $montoDescuento = $request->validated('monto_descuento');
        $alreadyPaid = false;

        DB::transaction(function () use ($encomienda, $caja, $facturacion, $tipoComprobante, $metodoPago, $montoDescuento, $request, &$alreadyPaid) {
            $locked = Encomienda::query()->whereKey($encomienda->id)->lockForUpdate()->firstOrFail();

            if ($locked->tipo_pago !== 'Credito' || $locked->estado_credito !== 'Pendiente') {
                $alreadyPaid = true;

                return;
            }

            $this->cobroService->applyPayment(
                $locked,
                $caja,
                $facturacion,
                $tipoComprobante,
                $metodoPago,
                $montoDescuento !== null ? (float) $montoDescuento : null,
                $request->validated('motivo_descuento'),
            );

            if ($locked->estado_encomienda !== 'ENTREGADO') {
                $locked->update([
                    'estado_encomienda' => 'ENTREGADO',
                    'fecha_entrega' => $locked->fecha_entrega ?? now(),
                ]);
            }
        });

        if ($alreadyPaid) {
            throw ValidationException::withMessages(['encomienda' => 'La encomienda ya fue cobrada.']);
        }

        $encomienda->refresh()->loadMissing('sucursalRemitente');
        $this->cobroService->emitInvoiceIfNeeded($encomienda, $encomienda->sucursalRemitente);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Cobro registrado correctamente para la encomienda {$encomienda->code}.",
        ]);

        return to_route('encomiendas.cobrar');
    }
}
