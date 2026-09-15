<?php

namespace App\Http\Controllers\Facturacion;

use App\Exports\InvoiceExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facturacion\StoreInvoiceRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\SunatUnidadMedida;
use App\Models\Package\Customer;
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
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $invoices = $this->filteredQuery($request)->latest('id')->paginate(10)->withQueryString();

        return Inertia::render('facturacion/comprobantes/index', [
            'invoices' => $invoices,
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'fecha' => (string) $request->query('fecha', ''),
                'forma_pago' => (string) $request->query('forma_pago', ''),
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $invoices = $this->filteredQuery($request)->latest('id')->get();

        return Excel::download(
            new InvoiceExport(
                $invoices,
                round($invoices->sum('mtoOperGravadas'), 2),
                round($invoices->sum('mtoIGV'), 2),
                round($invoices->sum('mtoImpVenta'), 2),
            ),
            'reporte-comprobantes-'.now()->format('Ymd_His').'.xlsx',
        );
    }

    /**
     * @return Builder<Invoice>
     */
    private function filteredQuery(Request $request): Builder
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');
        $formaPago = (string) $request->query('forma_pago', '');

        return Invoice::query()
            ->with(['client', 'encomienda'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha))
            ->when($formaPago !== '', fn ($query) => $query->where('formaPago_tipo', $formaPago));
    }

    public function create(Request $request, SucursalContext $sucursalContext): Response
    {
        $encomienda = null;
        $encomiendaId = $request->integer('encomienda_id');
        $tipoDoc = (string) $request->query('tipo_doc', '03');

        if ($encomiendaId > 0) {
            $encomienda = $this->accessibleEncomiendas($request)
                ->with(['facturacion', 'paquetes'])
                ->whereNull('doc_factura')
                ->find($encomiendaId);
        }

        return Inertia::render('facturacion/comprobantes/create', [
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get([
                'id', 'name', 'serieFactura', 'serieBoleta',
            ]),
            'unidades' => SunatUnidadMedida::query()->orderBy('codigo')->get(),
            'prefillEncomienda' => $encomienda ? [
                'id' => $encomienda->id,
                'code' => $encomienda->code,
                'sucursal_id' => $encomienda->sucursal_id,
                'tipo_pago' => $encomienda->tipo_pago,
                'client' => $encomienda->facturacion,
                'lines' => $encomienda->paquetes->map(fn ($paquete) => [
                    'descripcion' => $paquete->description,
                    'unidad' => $paquete->und_medida,
                    'cantidad' => (float) $paquete->cantidad,
                    'mtoPrecioUnitario' => (float) $paquete->amount,
                ])->values(),
            ] : null,
            'initialTipoDoc' => in_array($tipoDoc, ['01', '03'], true) ? $tipoDoc : '03',
            'documentFlow' => $request->boolean('document_flow'),
            'activeSucursalId' => $sucursalContext->active($request)?->id,
        ]);
    }

    public function store(StoreInvoiceRequest $request, InvoiceEmissionService $service): RedirectResponse
    {
        $encomiendaId = $request->validated('encomienda_id');

        try {
            DB::transaction(function () use ($request, $service, $encomiendaId): void {
                $client = Customer::query()->findOrFail((int) $request->validated('client_id'));
                $clientPhone = $request->validated('client_phone');

                if ($clientPhone !== null && $clientPhone !== '') {
                    $client->update(['phone' => $clientPhone]);
                }

                $sucursal = Sucursal::query()->findOrFail((int) $request->validated('sucursal_id'));
                $encomienda = null;
                $lines = $request->validated('lines');
                $formaPagoTipo = $request->validated('formaPago_tipo');

                if ($encomiendaId) {
                    $encomienda = $this->accessibleEncomiendas($request)
                        ->with('paquetes')
                        ->lockForUpdate()
                        ->findOrFail((int) $encomiendaId);

                    if ($encomienda->doc_factura !== null || $encomienda->invoice()->exists()) {
                        throw ValidationException::withMessages([
                            'encomienda_id' => 'Esta encomienda ya tiene una boleta o factura emitida.',
                        ]);
                    }

                    if ($sucursal->id !== $encomienda->sucursal_id) {
                        throw ValidationException::withMessages([
                            'sucursal_id' => 'El comprobante debe emitirse desde la sucursal de origen de la encomienda.',
                        ]);
                    }

                    $lines = $encomienda->paquetes->map(fn ($paquete) => [
                        'descripcion' => $paquete->description,
                        'unidad' => $paquete->und_medida,
                        'cantidad' => (float) $paquete->cantidad,
                        'mtoPrecioUnitario' => (float) $paquete->amount,
                    ])->all();
                }

                $invoice = $service->emitInvoice(
                    client: $client,
                    sucursal: $sucursal,
                    tipoDoc: $request->validated('tipoDoc'),
                    tipoOperacion: $request->validated('tipoOperacion'),
                    lines: $lines,
                    formaPagoTipo: $formaPagoTipo,
                    fechaVencimiento: $request->validated('fecha_vencimiento'),
                    tipoMoneda: $request->validated('tipoMoneda'),
                    encomienda: $encomienda,
                    observacion: $request->validated('observacion'),
                    docAdjunto: $request->validated('docAdjunto'),
                    docAdjuntoType: $request->validated('docAdjunto_type'),
                );

                $encomienda?->update(['doc_factura' => $invoice->id]);
            });
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['tipoOperacion' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comprobante emitido correctamente.']);

        return $request->boolean('document_flow')
            ? to_route('encomiendas.create')
            : to_route('facturacion.invoices.index');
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

    public function show(Invoice $invoice): Response
    {
        $invoice->load(['client', 'details', 'sucursal', 'encomienda']);

        return Inertia::render('facturacion/comprobantes/show', [
            'invoice' => $invoice,
        ]);
    }

    public function send(Invoice $invoice, SunatIntegrationService $sunat): RedirectResponse
    {
        $result = $sunat->sendInvoice($invoice);

        Inertia::flash('toast', $result['success']
            ? ['type' => 'success', 'message' => 'Comprobante enviado a SUNAT: '.($result['cdr']['description'] ?? 'aceptado.')]
            : ['type' => 'error', 'message' => $result['error']['message'] ?? 'Error al enviar el comprobante a SUNAT.']);

        return back();
    }

    public function sendBatch(Request $request, SunatIntegrationService $sunat): RedirectResponse
    {
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $invoices = Invoice::query()
            ->whereNull('xml_path')
            ->when($desde !== '' && $hasta !== '', fn ($q) => $q->whereBetween('fechaEmision', ["{$desde} 00:00:00", "{$hasta} 23:59:59"]))
            ->get();

        $enviados = 0;
        $errores = 0;
        foreach ($invoices as $invoice) {
            $result = $sunat->sendInvoice($invoice);
            $result['success'] ? $enviados++ : $errores++;
        }

        Inertia::flash('toast', ['type' => $errores > 0 ? 'error' : 'success', 'message' => "Enviados: {$enviados}. Con error: {$errores}."]);

        return back();
    }

    public function downloadXml(Invoice $invoice): mixed
    {
        if (! $invoice->xml_path || ! Storage::disk('local')->exists($invoice->xml_path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El XML aún no ha sido generado.']);

            return back();
        }

        return Storage::disk('local')->download($invoice->xml_path, "{$invoice->serie}-{$invoice->correlativo}.xml");
    }

    public function downloadCdr(Invoice $invoice): mixed
    {
        if (! $invoice->cdr_path || ! Storage::disk('local')->exists($invoice->cdr_path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El CDR aún no ha sido recibido de SUNAT.']);

            return back();
        }

        return Storage::disk('local')->download($invoice->cdr_path, "R-{$invoice->serie}-{$invoice->correlativo}.zip");
    }

    public function status(Invoice $invoice): JsonResponse
    {
        return response()->json([
            'cdr_code' => $invoice->cdr_code,
            'cdr_description' => $invoice->cdr_description,
            'cdr_note' => $invoice->cdr_note,
            'errorCode' => $invoice->errorCode,
            'errorMessage' => $invoice->errorMessage,
            'estado' => $invoice->estado,
            'xml_path' => $invoice->xml_path,
            'cdr_path' => $invoice->cdr_path,
        ]);
    }
}
