<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturacion\StoreInvoiceRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\SunatUnidadMedida;
use App\Models\Package\Customer;
use App\Services\InvoiceEmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');
        $formaPago = (string) $request->query('forma_pago', '');

        $invoices = Invoice::query()
            ->with('client')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha))
            ->when($formaPago !== '', fn ($query) => $query->where('formaPago_tipo', $formaPago))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('facturacion/comprobantes/index', [
            'invoices' => $invoices,
            'filters' => ['search' => $search, 'fecha' => $fecha, 'forma_pago' => $formaPago],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('facturacion/comprobantes/create', [
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get([
                'id', 'name', 'serieFactura', 'serieBoleta',
            ]),
            'unidades' => SunatUnidadMedida::query()->orderBy('codigo')->get(),
        ]);
    }

    public function store(StoreInvoiceRequest $request, InvoiceEmissionService $service): RedirectResponse
    {
        $client = Customer::query()->findOrFail((int) $request->validated('client_id'));
        $sucursal = Sucursal::query()->findOrFail((int) $request->validated('sucursal_id'));

        try {
            $service->emitInvoice(
                client: $client,
                sucursal: $sucursal,
                tipoDoc: $request->validated('tipoDoc'),
                tipoOperacion: $request->validated('tipoOperacion'),
                lines: $request->validated('lines'),
                formaPagoTipo: $request->validated('formaPago_tipo'),
                tipoMoneda: $request->validated('tipoMoneda'),
                observacion: $request->validated('observacion'),
                docAdjunto: $request->validated('docAdjunto'),
                docAdjuntoType: $request->validated('docAdjunto_type'),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['tipoOperacion' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comprobante emitido correctamente.']);

        return to_route('facturacion.invoices.index');
    }

    public function show(Invoice $invoice): Response
    {
        $invoice->load(['client', 'details', 'sucursal', 'encomienda']);

        return Inertia::render('facturacion/comprobantes/show', [
            'invoice' => $invoice,
        ]);
    }
}
