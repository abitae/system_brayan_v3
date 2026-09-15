<?php

namespace App\Http\Controllers\Facturacion;

use App\Exports\GuiaTransportistaExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facturacion\StoreDespatcheRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Despatche;
use App\Models\Package\Encomienda;
use App\Services\InvoiceEmissionService;
use App\Services\SucursalContext;
use App\Services\SunatIntegrationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DespatcheController extends Controller
{
    public function index(Request $request): Response
    {
        $despatches = $this->filteredQuery($request)->latest('id')->paginate(10)->withQueryString();

        return Inertia::render('facturacion/guias/index', [
            'despatches' => $despatches,
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'fecha' => (string) $request->query('fecha', ''),
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $despatches = $this->filteredQuery($request)->latest('id')->get();

        return Excel::download(
            new GuiaTransportistaExport($despatches),
            'reporte-guias-'.now()->format('Ymd_His').'.xlsx',
        );
    }

    /**
     * @return Builder<Despatche>
     */
    private function filteredQuery(Request $request): Builder
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        return Despatche::query()
            ->with('remitente', 'destinatario')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha));
    }

    public function create(Request $request, SucursalContext $sucursalContext): Response
    {
        $encomienda = null;
        $encomiendaId = $request->integer('encomienda_id');

        if ($encomiendaId > 0) {
            $encomienda = $this->accessibleEncomiendas($request)
                ->with(['remitente', 'destinatario', 'transportista', 'vehiculo', 'sucursalRemitente', 'sucursalDestinatario', 'paquetes'])
                ->whereNull('doc_guia')
                ->find($encomiendaId);
        }

        $nextInvoice = (string) $request->query('next_invoice', '');

        return Inertia::render('facturacion/guias/create', [
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get([
                'id', 'name', 'serieGuiaRemision',
            ]),
            'prefillEncomienda' => $encomienda,
            'nextInvoice' => in_array($nextInvoice, ['01', '03'], true) ? $nextInvoice : null,
            'documentFlow' => $request->boolean('document_flow'),
            'activeSucursalId' => $sucursalContext->active($request)?->id,
        ]);
    }

    public function searchEncomienda(Request $request): JsonResponse
    {
        $code = (string) $request->query('code', '');

        $encomienda = $this->accessibleEncomiendas($request)
            ->with(['remitente', 'destinatario', 'transportista', 'vehiculo', 'sucursalRemitente', 'sucursalDestinatario', 'paquetes'])
            ->where('code', $code)
            ->first();

        if ($encomienda && $encomienda->despatche()->exists()) {
            return response()->json(['encomienda' => null, 'message' => 'Esta encomienda ya tiene una guía de remisión emitida.']);
        }

        return response()->json(['encomienda' => $encomienda]);
    }

    public function store(StoreDespatcheRequest $request, InvoiceEmissionService $service): RedirectResponse
    {
        $encomiendaId = (int) $request->validated('encomienda_id');

        DB::transaction(function () use ($request, $service, $encomiendaId): void {
            $encomienda = $this->accessibleEncomiendas($request)
                ->lockForUpdate()
                ->findOrFail($encomiendaId);
            $sucursal = Sucursal::query()->findOrFail((int) $request->validated('sucursal_id'));

            if ($encomienda->doc_guia !== null || $encomienda->despatche()->exists()) {
                throw ValidationException::withMessages([
                    'encomienda_id' => 'Esta encomienda ya tiene una guía de remisión emitida.',
                ]);
            }

            if ($sucursal->id !== $encomienda->sucursal_id) {
                throw ValidationException::withMessages([
                    'sucursal_id' => 'La guía debe emitirse desde la sucursal de origen de la encomienda.',
                ]);
            }

            $overrides = array_filter(
                $request->safe()->only([
                    'chofer_tipoDoc', 'chofer_nroDoc', 'chofer_licencia', 'chofer_nombres', 'chofer_apellidos',
                    'vehiculo_placa', 'undPesoTotal', 'llegada_ubigueo', 'llegada_direccion',
                    'partida_ubigueo', 'partida_direccion',
                ]),
                fn ($value) => $value !== null && $value !== '',
            );

            $despatche = $service->emitDespatche(
                encomienda: $encomienda,
                sucursal: $sucursal,
                codTraslado: $request->validated('codTraslado'),
                modTraslado: $request->validated('modTraslado'),
                overrides: $overrides,
            );

            $encomienda->update(['doc_guia' => $despatche->id]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guía de remisión emitida correctamente.']);

        $nextInvoice = $request->validated('next_invoice');

        if ($nextInvoice) {
            return to_route('facturacion.invoices.create', [
                'encomienda_id' => $encomiendaId,
                'tipo_doc' => $nextInvoice,
                'document_flow' => 1,
            ]);
        }

        return $request->boolean('document_flow')
            ? to_route('encomiendas.create')
            : to_route('facturacion.despatches.index');
    }

    /**
     * @return Builder<Encomienda>
     */
    private function accessibleEncomiendas(Request $request): Builder
    {
        $query = Encomienda::query();

        if (! $request->user()->hasAnyRole(['SuperAdmin', 'Administrador'])) {
            $query->where('sucursal_id', $request->user()->sucursal_id);
        }

        return $query;
    }

    public function show(Despatche $despatche): Response
    {
        $despatche->load(['remitente', 'destinatario', 'details', 'encomienda']);

        return Inertia::render('facturacion/guias/show', [
            'despatche' => $despatche,
        ]);
    }

    public function send(Despatche $despatche, SunatIntegrationService $sunat): RedirectResponse
    {
        $result = $sunat->sendDespatche($despatche);

        Inertia::flash('toast', $result['success']
            ? ['type' => 'success', 'message' => 'Guía enviada a SUNAT. Ticket: '.$result['ticket']]
            : ['type' => 'error', 'message' => $result['error']['message'] ?? 'Error al enviar la guía a SUNAT.']);

        return back();
    }

    public function refreshStatus(Despatche $despatche, SunatIntegrationService $sunat): RedirectResponse
    {
        $result = $sunat->checkDespatcheStatus($despatche);

        Inertia::flash('toast', $result['success']
            ? ['type' => 'success', 'message' => 'Estado actualizado: '.($result['cdr']['description'] ?? 'aceptado.')]
            : ['type' => ($result['pending'] ?? false) ? 'info' : 'error', 'message' => $result['error']['message'] ?? 'Error al consultar el estado en SUNAT.']);

        return back();
    }

    public function sendBatch(Request $request, SunatIntegrationService $sunat): RedirectResponse
    {
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $pendientes = Despatche::query()
            ->whereNull('xml_path')
            ->when($desde !== '' && $hasta !== '', fn ($q) => $q->whereBetween('fechaEmision', ["{$desde} 00:00:00", "{$hasta} 23:59:59"]))
            ->get();

        $enSeguimiento = Despatche::query()
            ->whereNotNull('ticket')
            ->whereNull('cdr_code')
            ->when($desde !== '' && $hasta !== '', fn ($q) => $q->whereBetween('fechaEmision', ["{$desde} 00:00:00", "{$hasta} 23:59:59"]))
            ->get();

        $enviados = 0;
        $errores = 0;
        foreach ($pendientes as $despatche) {
            $result = $sunat->sendDespatche($despatche);
            $result['success'] ? $enviados++ : $errores++;
        }

        $actualizados = 0;
        foreach ($enSeguimiento as $despatche) {
            $result = $sunat->checkDespatcheStatus($despatche);
            if ($result['success']) {
                $actualizados++;
            }
        }

        Inertia::flash('toast', ['type' => $errores > 0 ? 'error' : 'success', 'message' => "Enviadas: {$enviados}. Actualizadas: {$actualizados}. Con error: {$errores}."]);

        return back();
    }

    public function downloadXml(Despatche $despatche): mixed
    {
        if (! $despatche->xml_path || ! Storage::disk('local')->exists($despatche->xml_path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El XML aún no ha sido generado.']);

            return back();
        }

        return Storage::disk('local')->download($despatche->xml_path, "{$despatche->serie}-{$despatche->correlativo}.xml");
    }

    public function downloadCdr(Despatche $despatche): mixed
    {
        if (! $despatche->cdr_path || ! Storage::disk('local')->exists($despatche->cdr_path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El CDR aún no ha sido recibido de SUNAT.']);

            return back();
        }

        return Storage::disk('local')->download($despatche->cdr_path, "R-{$despatche->serie}-{$despatche->correlativo}.zip");
    }

    public function status(Despatche $despatche): JsonResponse
    {
        return response()->json([
            'cdr_code' => $despatche->cdr_code,
            'cdr_description' => $despatche->cdr_description,
            'cdr_note' => $despatche->cdr_note,
            'errorCode' => $despatche->errorCode,
            'errorMessage' => $despatche->errorMessage,
            'estado' => $despatche->estado,
            'ticket' => $despatche->ticket,
            'xml_path' => $despatche->xml_path,
            'cdr_path' => $despatche->cdr_path,
        ]);
    }
}
