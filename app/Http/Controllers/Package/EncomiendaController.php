<?php

namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\StoreEncomiendaRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Configuration\SucursalConfiguration;
use App\Models\Facturacion\SunatTipoDocumentoIdentidad;
use App\Models\Facturacion\SunatUnidadMedida;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Services\CajaService;
use App\Services\InvoiceEmissionService;
use App\Services\SucursalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EncomiendaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly InvoiceEmissionService $invoiceService,
        private readonly SucursalContext $sucursalContext,
    ) {}

    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $sucursal = $this->sucursalContext->active($request);

        if (! $sucursal) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No existe una sucursal activa disponible para registrar encomiendas.']);

            return to_route('dashboard');
        }

        $caja = $this->cajaService->activeFor($user);

        if (! $caja) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Debe abrir caja para registrar encomiendas.']);

            return to_route('caja.index');
        }

        $rutas = SucursalConfiguration::query()
            ->with(['destino', 'vehiculo', 'transportista'])
            ->where('sucursal_id', $sucursal->id)
            ->where('isActive', true)
            ->get();

        $ubigeos = DB::table('ubigeo')
            ->whereNotNull('ubigeo2')
            ->orderBy('texto_ubigeo')
            ->get(['ubigeo2', 'dpto', 'prov', 'distrito'])
            ->map(fn ($row) => [
                'code' => $row->ubigeo2,
                'label' => "{$row->dpto} - {$row->prov} - {$row->distrito}",
            ]);

        $registeredEncomienda = null;
        $registeredId = $request->integer('registered');
        $documentOptions = $request->validate([
            'guide' => ['nullable', Rule::in(['0', '1'])],
            'invoice' => ['nullable', Rule::in(['none', '01', '03'])],
        ]);

        if ($registeredId > 0) {
            $registeredEncomienda = Encomienda::query()
                ->with(['ticket:id', 'invoice:id', 'despatche:id', 'facturacion:id,name,code,type_code'])
                ->when(
                    ! $user->hasAnyRole(['SuperAdmin', 'Administrador']),
                    fn ($query) => $query->where('sucursal_id', $user->sucursal_id),
                )
                ->find($registeredId);
        }

        return Inertia::render('package/encomiendas/register', [
            'sucursalOrigen' => $sucursal,
            'rutas' => $rutas,
            'unidades' => SunatUnidadMedida::query()->orderBy('codigo')->get(),
            'tiposDocumento' => SunatTipoDocumentoIdentidad::query()->orderBy('codigo')->get(['codigo', 'sigla']),
            'metodosPago' => CajaService::METODOS_PAGO,
            'ubigeos' => $ubigeos,
            'registeredEncomienda' => $registeredEncomienda ? [
                'id' => $registeredEncomienda->id,
                'code' => $registeredEncomienda->code,
                'isHome' => $registeredEncomienda->isHome,
                'isPickupHome' => $registeredEncomienda->isPickupHome,
                'ticketId' => $registeredEncomienda->doc_ticket,
                'guideId' => $registeredEncomienda->doc_guia,
                'invoiceId' => $registeredEncomienda->doc_factura,
                'billingCustomer' => $registeredEncomienda->facturacion,
                'guideSelected' => array_key_exists('guide', $documentOptions)
                    ? $documentOptions['guide'] === '1'
                    : ($registeredEncomienda->isHome || $registeredEncomienda->isPickupHome),
                'invoiceSelected' => $documentOptions['invoice'] ?? 'none',
            ] : null,
        ]);
    }

    public function store(StoreEncomiendaRequest $request): RedirectResponse
    {
        $user = $request->user();
        $sucursal = $this->sucursalContext->active($request);
        $sucursalSolicitada = Sucursal::query()
            ->whereKey((int) $request->validated('sucursal_id'))
            ->where('isActive', true)
            ->first();

        if (! $sucursal && $user->hasRole('SuperAdmin')) {
            $sucursal = $sucursalSolicitada;
        }

        if (! $sucursal) {
            throw ValidationException::withMessages([
                'sucursal_id' => 'Seleccione una sucursal activa antes de registrar la encomienda.',
            ]);
        }

        if (! $sucursalSolicitada || $sucursalSolicitada->id !== $sucursal->id) {
            throw ValidationException::withMessages([
                'sucursal_id' => 'La sucursal activa cambió. Recargue el formulario antes de registrar la encomienda.',
            ]);
        }

        $caja = $this->cajaService->activeFor($user);

        if (! $caja) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Debe abrir caja para registrar encomiendas.']);

            return to_route('caja.index');
        }

        $ruta = SucursalConfiguration::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('sucursal_destino_id', $request->validated('sucursal_dest_id'))
            ->where('isActive', true)
            ->first();

        if (! $ruta) {
            throw ValidationException::withMessages([
                'sucursal_dest_id' => 'No existe una ruta activa configurada desde su sucursal hacia el destino seleccionado.',
            ]);
        }

        $remitente = Customer::query()->findOrFail((int) $request->validated('remitente_id'));
        $destinatario = Customer::query()->findOrFail((int) $request->validated('destinatario_id'));

        $isHome = $request->boolean('isHome');
        $isPickupHome = $request->boolean('isPickupHome');

        $isContraEntrega = $request->validated('estado_pago') === 'CONTRA ENTREGA';

        $metodoPago = $isContraEntrega ? CajaService::EFECTIVO : $request->validated('metodo_pago');
        $tipoPago = $isContraEntrega ? 'Credito' : 'Contado';
        $estadoCredito = $isContraEntrega ? 'Pendiente' : 'Cancelado';

        $pin = (int) $request->validated('pin1');

        $docsTraslado = $request->validated('docsTraslado') ?? [];
        $requiresTransportPoints = $docsTraslado !== [] || $isHome || $isPickupHome;

        if ($requiresTransportPoints) {
            $request->validate([
                'partida_direccion' => ['required', 'string'],
                'partida_ubigeo' => ['required', 'string'],
                'llegada_direccion' => ['required', 'string'],
                'llegada_ubigeo' => ['required', 'string'],
            ], [
                'partida_direccion.required' => 'La guía de remisión requiere la dirección de partida.',
                'partida_ubigeo.required' => 'La guía de remisión requiere el ubigeo de partida.',
                'llegada_direccion.required' => 'La guía de remisión requiere la dirección de llegada.',
                'llegada_ubigeo.required' => 'La guía de remisión requiere el ubigeo de llegada.',
            ]);
        }

        $paquetesInput = $request->validated('paquetes');
        $paquetesData = array_map(
            fn (array $p): array => [
                'cantidad' => (float) $p['cantidad'],
                'und_medida' => $p['und_medida'],
                'description' => $p['description'],
                'peso' => (string) $p['peso'],
                'amount' => (float) $p['amount'],
                'sub_total' => round((float) $p['amount'] * (float) $p['cantidad'], 2),
            ],
            $paquetesInput,
        );

        $monto = round(array_sum(array_column($paquetesData, 'sub_total')), 2);
        $cantidad = array_sum(array_column($paquetesData, 'cantidad'));

        $encomienda = DB::transaction(function () use (
            $request, $user, $sucursal, $ruta, $remitente, $destinatario,
            $isHome, $isPickupHome, $isContraEntrega, $metodoPago, $tipoPago, $estadoCredito,
            $pin, $docsTraslado, $paquetesData, $monto, $cantidad, $caja,
        ): Encomienda {
            $remitenteData = [
                'address' => $isPickupHome
                    ? $request->validated('partida_direccion')
                    : ($request->validated('remitente_address') ?? $remitente->address),
                'phone' => $request->validated('remitente_phone') ?? $remitente->phone,
            ];

            if ($isPickupHome) {
                $remitenteData['ubigeo'] = $request->validated('partida_ubigeo');
            }

            $remitente->update($remitenteData);

            $destinatarioData = [
                'address' => $isHome
                    ? $request->validated('llegada_direccion')
                    : ($request->validated('destinatario_address') ?? $destinatario->address),
                'phone' => $request->validated('destinatario_phone') ?? $destinatario->phone,
            ];

            if ($isHome) {
                $destinatarioData['ubigeo'] = $request->validated('llegada_ubigeo');
            }

            $destinatario->update($destinatarioData);

            $correlativo = Encomienda::query()->count() + 1;
            $code = "{$sucursal->code}-{$user->id}{$correlativo}";

            $encomienda = Encomienda::query()->create([
                'code' => $code,
                'user_id' => $user->id,
                'transportista_id' => $ruta->transportista_id,
                'vehiculo_id' => $ruta->vehiculo_id,
                'customer_id' => $remitente->id,
                'sucursal_id' => $sucursal->id,
                'customer_dest_id' => $destinatario->id,
                'sucursal_dest_id' => $ruta->sucursal_destino_id,
                'partida_direccion' => $request->validated('partida_direccion'),
                'partida_ubigeo' => $request->validated('partida_ubigeo'),
                'llegada_direccion' => $request->validated('llegada_direccion'),
                'llegada_ubigeo' => $request->validated('llegada_ubigeo'),
                'customer_fact_id' => $remitente->id,
                'cantidad' => $cantidad,
                'monto' => $monto,
                'fecha_creacion' => now(),
                'estado_pago' => $request->validated('estado_pago'),
                'tipo_pago' => $tipoPago,
                'metodo_pago' => $metodoPago,
                'tipo_comprobante' => 'TICKET',
                'estado_credito' => $estadoCredito,
                'docsTraslado' => $docsTraslado,
                'glosa' => $request->validated('glosa'),
                'observation' => $request->validated('observation'),
                'estado_encomienda' => 'REGISTRADO',
                'pin' => $pin,
                'isHome' => $isHome,
                'isPickupHome' => $isPickupHome,
                'isReturn' => $request->boolean('isReturn'),
                'isTransbordo' => false,
                'isActive' => true,
            ]);

            foreach ($paquetesData as $paquete) {
                $encomienda->paquetes()->create($paquete);
            }

            if (! $isContraEntrega) {
                $this->cajaService->entry(
                    $caja,
                    $monto,
                    'REGISTRO TICKET',
                    $metodoPago,
                    $encomienda->code,
                );
            }

            $ticket = $this->invoiceService->emitTicket($encomienda);
            $encomienda->update(['doc_ticket' => $ticket->id]);

            return $encomienda;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Encomienda {$encomienda->code} registrada correctamente.",
        ]);

        return to_route('encomiendas.create', ['registered' => $encomienda->id]);
    }

    public function historial(Request $request): Response
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');
        $estado = (string) $request->query('estado', '');

        $query = Encomienda::query()
            ->with([
                'remitente', 'destinatario', 'facturacion',
                'sucursalRemitente', 'sucursalDestinatario',
                'paquetes', 'ticket', 'invoice', 'despatche',
            ]);

        if (! $isGlobalAdmin && $user->sucursal_id) {
            $query->where(fn ($q) => $q->where('sucursal_id', $user->sucursal_id)
                ->orWhere('sucursal_dest_id', $user->sucursal_id));
        }

        $query->when($search !== '', function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        });

        $query->when($fecha !== '', fn ($q) => $q->whereDate('fecha_creacion', $fecha));
        $query->when($estado !== '', fn ($q) => $q->where('estado_encomienda', $estado));

        return Inertia::render('package/encomiendas/historial', [
            'encomiendas' => $query->latest('fecha_creacion')->paginate(10)->withQueryString(),
            'filters' => ['search' => $search, 'fecha' => $fecha, 'estado' => $estado],
        ]);
    }
}
