<?php

namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\DeliverEncomiendaRequest;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Services\CajaService;
use App\Services\EncomiendaCobroService;
use App\Services\SucursalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Entrega en agencia (RF-ENC-16 a 18) y a domicilio (RF-ENC-19): comparten la
 * misma mecánica de verificación de identidad (documento + PIN) y de cobro
 * contra-entrega, y solo difieren en el filtro isHome y las rutas expuestas.
 */
class EncomiendaEntregaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly EncomiendaCobroService $cobroService,
        private readonly SucursalContext $sucursalContext,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        return $this->renderList($request, isHome: false, view: 'package/encomiendas/entregar');
    }

    public function home(Request $request): Response|RedirectResponse
    {
        return $this->renderList($request, isHome: true, view: 'package/encomiendas/domicilio');
    }

    public function store(DeliverEncomiendaRequest $request, Encomienda $encomienda): RedirectResponse
    {
        return $this->processDelivery($request, $encomienda, isHome: false, routeName: 'encomiendas.entregar');
    }

    public function storeHome(DeliverEncomiendaRequest $request, Encomienda $encomienda): RedirectResponse
    {
        return $this->processDelivery($request, $encomienda, isHome: true, routeName: 'encomiendas.domicilio');
    }

    private function renderList(Request $request, bool $isHome, string $view): Response|RedirectResponse
    {
        $user = $request->user();
        $sucursal = $this->sucursalContext->active($request);

        abort_unless($sucursal !== null, 403, 'No existe una sucursal activa disponible.');

        $caja = $this->cajaService->activeFor($user);

        if (! $caja) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Debe abrir caja para entregar encomiendas.']);

            return to_route('caja.index');
        }

        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        $encomiendas = Encomienda::query()
            ->with(['remitente', 'destinatario', 'facturacion', 'sucursalRemitente', 'paquetes'])
            ->where('sucursal_dest_id', $sucursal->id)
            ->where('estado_encomienda', 'RECIBIDO')
            ->where('isHome', $isHome)
            ->when($isHome, fn ($q) => $q->where('isReturn', false))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($q) => $q->whereDate('fecha_recepcion', $fecha))
            ->latest('fecha_recepcion')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render($view, [
            'encomiendas' => $encomiendas,
            'filters' => ['search' => $search, 'fecha' => $fecha],
            'metodosPago' => CajaService::METODOS_PAGO,
        ]);
    }

    private function processDelivery(DeliverEncomiendaRequest $request, Encomienda $encomienda, bool $isHome, string $routeName): RedirectResponse
    {
        $user = $request->user();
        $sucursal = $this->sucursalContext->active($request);

        abort_unless($sucursal !== null, 403, 'No existe una sucursal activa disponible.');
        abort_unless($encomienda->sucursal_dest_id === $sucursal->id, 403);
        abort_unless($encomienda->isHome === $isHome, 404);

        $caja = $this->cajaService->activeFor($user);

        if (! $caja) {
            throw ValidationException::withMessages(['caja' => 'Debe abrir caja para entregar encomiendas.']);
        }

        $encomienda->loadMissing('destinatario');

        if ($encomienda->destinatario->code !== $request->validated('documento') || $encomienda->pin !== (int) $request->validated('pin')) {
            throw ValidationException::withMessages([
                'pin' => 'El documento o el PIN no coinciden con el destinatario.',
            ]);
        }

        $alreadyDelivered = false;

        DB::transaction(function () use ($request, $encomienda, $caja, &$alreadyDelivered) {
            $locked = Encomienda::query()->whereKey($encomienda->id)->lockForUpdate()->firstOrFail();

            if ($locked->estado_encomienda !== 'RECIBIDO') {
                $alreadyDelivered = true;

                return;
            }

            if ($locked->estado_pago === 'PAGADO') {
                $locked->update(['estado_encomienda' => 'ENTREGADO', 'fecha_entrega' => now()]);

                return;
            }

            $facturacion = Customer::query()->findOrFail(
                (int) $request->validated('customer_fact_id', $locked->customer_fact_id),
            );
            $tipoComprobante = (string) $request->validated('tipo_comprobante', $locked->tipo_comprobante);
            $metodoPago = (string) $request->validated('metodo_pago', $locked->metodo_pago ?? CajaService::EFECTIVO);

            if ($tipoComprobante === 'FACTURA' && $facturacion->type_code !== '6') {
                throw ValidationException::withMessages([
                    'customer_fact_id' => 'Una Factura requiere un cliente de facturación con RUC.',
                ]);
            }

            if ($facturacion->id !== $locked->customer_fact_id) {
                $facturacion->update([
                    'address' => $request->validated('customer_fact_address') ?? $facturacion->address,
                    'phone' => $request->validated('customer_fact_phone') ?? $facturacion->phone,
                ]);
            }

            $montoDescuento = $request->validated('monto_descuento');

            $this->cobroService->applyPayment(
                $locked,
                $caja,
                $facturacion,
                $tipoComprobante,
                $metodoPago,
                $montoDescuento !== null ? (float) $montoDescuento : null,
                $request->validated('motivo_descuento'),
            );

            $locked->update(['estado_encomienda' => 'ENTREGADO', 'fecha_entrega' => now()]);
        });

        if ($alreadyDelivered) {
            throw ValidationException::withMessages([
                'encomienda' => 'La encomienda ya fue entregada o no está disponible para entrega.',
            ]);
        }

        $encomienda->refresh();
        $this->cobroService->emitInvoiceIfNeeded($encomienda, $sucursal);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Encomienda {$encomienda->code} entregada correctamente.",
        ]);

        return to_route($routeName);
    }
}
