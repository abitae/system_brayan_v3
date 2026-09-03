<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturacion\StoreNoteRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\SunatMotivoNota;
use App\Services\InvoiceEmissionService;
use App\Services\SunatIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        $notes = Note::query()
            ->with('client')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhere('numDocfectado', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('facturacion/notas/index', [
            'notes' => $notes,
            'filters' => ['search' => $search, 'fecha' => $fecha],
        ]);
    }

    public function create(Request $request): Response
    {
        $invoiceId = $request->query('invoice');
        $invoice = $invoiceId
            ? Invoice::query()->with(['client', 'details'])->find($invoiceId)
            : null;

        return Inertia::render('facturacion/notas/create', [
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get([
                'id', 'name', 'serieNotaCreditoFactura', 'serieNotaCreditoBoleta',
            ]),
            'motivos' => SunatMotivoNota::query()->orderBy('codigo')->get(),
            'invoice' => $invoice,
        ]);
    }

    public function searchInvoice(Request $request): JsonResponse
    {
        $search = (string) $request->query('search', '');

        $invoices = Invoice::query()
            ->with('client')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('id')
            ->limit(10)
            ->get(['id', 'client_id', 'tipoDoc', 'serie', 'correlativo', 'mtoImpVenta']);

        return response()->json(['invoices' => $invoices]);
    }

    public function store(StoreNoteRequest $request, InvoiceEmissionService $service): RedirectResponse
    {
        $invoice = Invoice::query()->findOrFail((int) $request->validated('invoice_id'));
        $sucursal = Sucursal::query()->findOrFail((int) $request->validated('sucursal_id'));

        try {
            $service->emitNote(
                $invoice,
                $sucursal,
                $request->validated('codMotivo'),
                $request->validated('lines') ?: null,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['codMotivo' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota de crédito emitida correctamente.']);

        return to_route('facturacion.notes.index');
    }

    public function show(Note $note): Response
    {
        $note->load(['client', 'details', 'sucursal']);

        return Inertia::render('facturacion/notas/show', [
            'note' => $note,
        ]);
    }

    public function send(Note $note, SunatIntegrationService $sunat): RedirectResponse
    {
        $result = $sunat->sendNote($note);

        Inertia::flash('toast', $result['success']
            ? ['type' => 'success', 'message' => 'Nota de crédito enviada a SUNAT: '.($result['cdr']['description'] ?? 'aceptada.')]
            : ['type' => 'error', 'message' => $result['error']['message'] ?? 'Error al enviar la nota a SUNAT.']);

        return back();
    }

    public function sendBatch(Request $request, SunatIntegrationService $sunat): RedirectResponse
    {
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $notes = Note::query()
            ->whereNull('xml_path')
            ->when($desde !== '' && $hasta !== '', fn ($q) => $q->whereBetween('fechaEmision', [$desde, $hasta]))
            ->get();

        $enviados = 0;
        $errores = 0;
        foreach ($notes as $note) {
            $result = $sunat->sendNote($note);
            $result['success'] ? $enviados++ : $errores++;
        }

        Inertia::flash('toast', ['type' => $errores > 0 ? 'error' : 'success', 'message' => "Enviadas: {$enviados}. Con error: {$errores}."]);

        return back();
    }

    public function downloadXml(Note $note): mixed
    {
        if (! $note->xml_path || ! Storage::disk('local')->exists($note->xml_path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El XML aún no ha sido generado.']);

            return back();
        }

        return Storage::disk('local')->download($note->xml_path, "{$note->serie}-{$note->correlativo}.xml");
    }

    public function downloadCdr(Note $note): mixed
    {
        if (! $note->cdr_path || ! Storage::disk('local')->exists($note->cdr_path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El CDR aún no ha sido recibido de SUNAT.']);

            return back();
        }

        return Storage::disk('local')->download($note->cdr_path, "R-{$note->serie}-{$note->correlativo}.zip");
    }

    public function status(Note $note): JsonResponse
    {
        return response()->json([
            'cdr_code' => $note->cdr_code,
            'cdr_description' => $note->cdr_description,
            'cdr_note' => $note->cdr_note,
            'errorCode' => $note->errorCode,
            'errorMessage' => $note->errorMessage,
            'estado' => $note->estado,
            'xml_path' => $note->xml_path,
            'cdr_path' => $note->cdr_path,
        ]);
    }
}
