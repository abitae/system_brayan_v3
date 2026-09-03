<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Services\SunatIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Anulación de comprobantes aceptados por SUNAT (Fase 7): Facturas se anulan
 * de forma individual (comunicación de baja); Boletas solo se pueden anular
 * en bloque mediante el resumen diario de la sucursal/fecha, tal como exige
 * SUNAT — por eso viven en una sección propia en vez de en /comprobantes.
 */
class SunatVoidController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        $invoices = Invoice::query()
            ->with('client')
            ->where('cdr_code', '0')
            ->where(fn ($q) => $q->whereNull('estado')->orWhere('estado', '!=', 'ANULADO'))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('facturacion/anulaciones/index', [
            'invoices' => $invoices,
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search, 'fecha' => $fecha],
        ]);
    }

    public function voidInvoice(Request $request, Invoice $invoice, SunatIntegrationService $sunat): RedirectResponse
    {
        $data = $request->validate([
            'motivo' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $result = $sunat->voidInvoice($invoice, $data['motivo']);

        Inertia::flash('toast', $result['success']
            ? ['type' => 'success', 'message' => 'Factura anulada correctamente.']
            : ['type' => 'error', 'message' => $result['error']['message'] ?? 'Error al anular la factura.']);

        return back();
    }

    public function voidSummary(Request $request, SunatIntegrationService $sunat): RedirectResponse
    {
        $data = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists(Sucursal::class, 'id')],
            'fecha' => ['required', 'date'],
            'motivo' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $sucursal = Sucursal::query()->findOrFail((int) $data['sucursal_id']);
        $result = $sunat->voidInvoicesSummary($sucursal, Carbon::parse($data['fecha']), $data['motivo']);

        Inertia::flash('toast', $result['success']
            ? ['type' => 'success', 'message' => "Resumen de anulación enviado. Boletas anuladas: {$result['count']}."]
            : ['type' => 'error', 'message' => $result['error']['message'] ?? 'Error al anular las boletas.']);

        return back();
    }
}
