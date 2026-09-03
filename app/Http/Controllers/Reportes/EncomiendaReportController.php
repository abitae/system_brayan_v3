<?php

namespace App\Http\Controllers\Reportes;

use App\Exports\ReportEncomiendaExport;
use App\Http\Controllers\Controller;
use App\Models\Configuration\Sucursal;
use App\Models\Package\Encomienda;
use App\Services\CajaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * RF-REP-01: reporte detallado de encomiendas con los mismos filtros que el
 * historial (Fase 6), más estado de pago, método de pago y tipo de comprobante.
 * Alcance por sucursal: SuperAdmin/Administrador ven todas; el resto solo la suya.
 */
class EncomiendaReportController extends Controller
{
    private const ESTADOS = ['REGISTRADO', 'ENVIADO', 'RECIBIDO', 'ENTREGADO', 'RETORNADO'];

    private const ESTADOS_PAGO = ['PAGADO', 'CONTRA ENTREGA'];

    private const TIPOS_COMPROBANTE = ['TICKET', 'BOLETA', 'FACTURA'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);
        $sucursalId = $isGlobalAdmin
            ? (string) $request->query('sucursal_id', '')
            : (string) ($user->sucursal_id ?? '');

        return Inertia::render('reportes/encomiendas/index', [
            'encomiendas' => $this->filteredQuery($request)->latest('fecha_creacion')->paginate(15)->withQueryString(),
            'sucursales' => $isGlobalAdmin
                ? Sucursal::query()->where('isActive', true)->orderBy('name')->get(['id', 'name', 'code'])
                : [],
            'isGlobalAdmin' => $isGlobalAdmin,
            'estados' => self::ESTADOS,
            'estadosPago' => self::ESTADOS_PAGO,
            'metodosPago' => CajaService::METODOS_PAGO,
            'tiposComprobante' => self::TIPOS_COMPROBANTE,
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'desde' => (string) $request->query('desde', ''),
                'hasta' => (string) $request->query('hasta', ''),
                'estado_encomienda' => (string) $request->query('estado_encomienda', ''),
                'estado_pago' => (string) $request->query('estado_pago', ''),
                'metodo_pago' => (string) $request->query('metodo_pago', ''),
                'tipo_comprobante' => (string) $request->query('tipo_comprobante', ''),
                'sucursal_id' => $sucursalId,
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $encomiendas = $this->filteredQuery($request)->latest('fecha_creacion')->get();

        return Excel::download(
            new ReportEncomiendaExport($encomiendas),
            'reporte-encomiendas-'.now()->format('Ymd_His').'.xlsx',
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
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');
        $estadoEncomienda = (string) $request->query('estado_encomienda', '');
        $estadoPago = (string) $request->query('estado_pago', '');
        $metodoPago = (string) $request->query('metodo_pago', '');
        $tipoComprobante = (string) $request->query('tipo_comprobante', '');
        $sucursalId = $isGlobalAdmin
            ? (string) $request->query('sucursal_id', '')
            : (string) ($user->sucursal_id ?? '');

        $query = Encomienda::query()
            ->with([
                'remitente', 'destinatario', 'facturacion',
                'sucursalRemitente', 'sucursalDestinatario',
                'paquetes', 'ticket', 'invoice', 'despatche',
            ]);

        if ($sucursalId !== '') {
            $query->where(fn ($q) => $q->where('sucursal_id', (int) $sucursalId)
                ->orWhere('sucursal_dest_id', (int) $sucursalId));
        } elseif (! $isGlobalAdmin) {
            $query->whereRaw('1 = 0');
        }

        $query->when($search !== '', function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        });

        $query->when(
            $desde !== '' && $hasta !== '',
            fn ($q) => $q->whereBetween('fecha_creacion', ["{$desde} 00:00:00", "{$hasta} 23:59:59"]),
        );
        $query->when($estadoEncomienda !== '', fn ($q) => $q->where('estado_encomienda', $estadoEncomienda));
        $query->when($estadoPago !== '', fn ($q) => $q->where('estado_pago', $estadoPago));
        $query->when($metodoPago !== '', fn ($q) => $q->where('metodo_pago', $metodoPago));
        $query->when($tipoComprobante !== '', fn ($q) => $q->where('tipo_comprobante', $tipoComprobante));

        return $query;
    }
}
