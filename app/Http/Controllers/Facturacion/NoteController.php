<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturacion\StoreNoteRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\SunatMotivoNota;
use App\Services\InvoiceEmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
