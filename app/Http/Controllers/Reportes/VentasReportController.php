<?php

namespace App\Http\Controllers\Reportes;

use App\Exports\ReportVentasExport;
use App\Http\Controllers\Controller;
use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\InvoiceDetail;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\NoteDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * RF-REP-03: registro de ventas mensual (formato PLE/SUNAT) a nivel de línea
 * de detalle, no de documento. Un comprobante con 3 líneas genera 3 filas.
 */
class VentasReportController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);
        $sucursalId = $isGlobalAdmin
            ? (string) $request->query('sucursal_id', '')
            : (string) ($user->sucursal_id ?? '');

        $mes = (string) $request->query('mes', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $mes)) {
            $mes = now()->format('Y-m');
        }
        $origen = (string) $request->query('origen', 'todos');
        if (! in_array($origen, ['todos', 'invoices', 'notes'], true)) {
            $origen = 'todos';
        }

        $inicio = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfMonth();
        $fin = $inicio->copy()->endOfMonth();

        $rows = $this->buildRows($isGlobalAdmin, $sucursalId, $origen, $inicio, $fin);

        $page = max(1, (int) $request->query('page', 1));
        $items = $rows->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $rows->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'pageName' => 'page', 'query' => $request->query()],
        );

        return Inertia::render('reportes/ventas/index', [
            'lineas' => $paginator,
            'totales' => [
                'lineas' => $rows->count(),
                'documentos' => $rows->pluck('document_key')->unique()->count(),
                'base' => round($rows->sum('base_gravada'), 2),
                'igv' => round($rows->sum('igv'), 2),
                'ventas' => round($rows->sum('importe_total'), 2),
            ],
            'sucursales' => $isGlobalAdmin
                ? Sucursal::query()->where('isActive', true)->orderBy('name')->get(['id', 'name', 'code'])
                : [],
            'isGlobalAdmin' => $isGlobalAdmin,
            'filters' => [
                'mes' => $mes,
                'sucursal_id' => $sucursalId,
                'origen' => $origen,
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);
        $sucursalId = $isGlobalAdmin
            ? (string) $request->query('sucursal_id', '')
            : (string) ($user->sucursal_id ?? '');

        $mes = (string) $request->query('mes', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $mes)) {
            $mes = now()->format('Y-m');
        }
        $origen = (string) $request->query('origen', 'todos');
        if (! in_array($origen, ['todos', 'invoices', 'notes'], true)) {
            $origen = 'todos';
        }

        $inicio = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfMonth();
        $fin = $inicio->copy()->endOfMonth();

        $rows = $this->buildRows($isGlobalAdmin, $sucursalId, $origen, $inicio, $fin);
        $companyName = Company::query()->value('razonSocial') ?? 'EMPRESA';

        return Excel::download(
            new ReportVentasExport($rows->values()->all(), $companyName, $inicio, $fin),
            'registro-ventas-'.$inicio->format('Ym').'.xlsx',
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRows(bool $isGlobalAdmin, string $sucursalId, string $origen, Carbon $inicio, Carbon $fin): Collection
    {
        $invoiceRows = collect();
        $noteRows = collect();

        if (in_array($origen, ['todos', 'invoices'], true)) {
            $invoicesQuery = Invoice::query()->with(['client', 'details']);
            $this->applyScope($invoicesQuery, $isGlobalAdmin, $sucursalId);

            $invoiceRows = $invoicesQuery
                ->whereBetween('fechaEmision', [$inicio->toDateTimeString(), $fin->toDateTimeString()])
                ->get()
                ->flatMap(fn (Invoice $invoice) => $this->mapInvoiceRows($invoice));
        }

        if (in_array($origen, ['todos', 'notes'], true)) {
            $notesQuery = Note::query()->with(['client', 'details']);
            $this->applyScope($notesQuery, $isGlobalAdmin, $sucursalId);

            $noteRows = $notesQuery
                ->whereBetween('fechaEmision', [$inicio->toDateString(), $fin->toDateString()])
                ->get()
                ->flatMap(fn (Note $note) => $this->mapNoteRows($note));
        }

        return $invoiceRows->concat($noteRows)
            ->sortByDesc('fecha_emision_raw')
            ->values();
    }

    /**
     * @param  Builder<Invoice>|Builder<Note>  $query
     */
    private function applyScope($query, bool $isGlobalAdmin, string $sucursalId): void
    {
        if ($sucursalId !== '') {
            $query->where('sucursal_id', (int) $sucursalId);
        } elseif (! $isGlobalAdmin) {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function mapInvoiceRows(Invoice $invoice): Collection
    {
        $details = collect($invoice->details);
        $details = $details->isNotEmpty() ? $details : collect([$this->fallbackDetail(
            (float) $invoice->mtoOperGravadas,
            (float) $invoice->mtoIGV,
            (float) $invoice->mtoImpVenta,
        )]);

        return $details->map(fn ($detail) => $this->baseRow(
            document: $invoice,
            detail: $detail,
            sign: $invoice->estado === 'ANULADO' ? 0 : 1,
            formaPago: $invoice->formaPago_tipo ?: '-',
        ));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function mapNoteRows(Note $note): Collection
    {
        $details = collect($note->details);
        $details = $details->isNotEmpty() ? $details : collect([$this->fallbackDetail(
            (float) $note->mtoOperGravadas,
            (float) $note->mtoIGV,
            (float) $note->mtoImpVenta,
        )]);

        return $details->map(fn ($detail) => $this->baseRow(
            document: $note,
            detail: $detail,
            sign: -1,
            formaPago: '-',
            reference: $this->referenceData($note),
        ));
    }

    /**
     * @return array{descripcion: string, cantidad: float, tipAfeIgv: string, mtoValorVenta: float, igv: float, mtoPrecioUnitario: float}
     */
    private function fallbackDetail(float $base, float $igv, float $total): array
    {
        return [
            'descripcion' => '',
            'cantidad' => 0.0,
            'tipAfeIgv' => '10',
            'mtoValorVenta' => $base,
            'igv' => $igv,
            'mtoPrecioUnitario' => $total,
        ];
    }

    /**
     * @param  InvoiceDetail|NoteDetail|array<string, mixed>  $detail
     * @param  array{fecha?: string, tipo?: string, serie?: string, numero?: string}  $reference
     * @return array<string, mixed>
     */
    private function baseRow(Invoice|Note $document, InvoiceDetail|NoteDetail|array $detail, int $sign, string $formaPago, array $reference = []): array
    {
        $descripcion = is_array($detail) ? $detail['descripcion'] : $detail->descripcion;
        $cantidad = (float) (is_array($detail) ? $detail['cantidad'] : $detail->cantidad);
        $tipoAfectacion = (string) (is_array($detail) ? $detail['tipAfeIgv'] : $detail->tipAfeIgv);
        $mtoValorVenta = (float) (is_array($detail) ? $detail['mtoValorVenta'] : $detail->mtoValorVenta);
        $igvDetalle = (float) (is_array($detail) ? $detail['igv'] : $detail->igv);
        $mtoPrecioUnitario = (float) (is_array($detail) ? $detail['mtoPrecioUnitario'] : $detail->mtoPrecioUnitario);

        $fechaEmision = Carbon::parse($document->fechaEmision);
        $fechaProceso = $document->created_at ? Carbon::parse($document->created_at) : $fechaEmision;
        $anulado = $document instanceof Invoice && $document->estado === 'ANULADO';

        $valorVenta = round($mtoValorVenta * $sign, 2);
        $igv = round($igvDetalle * $sign, 2);
        $importeTotal = round(($mtoPrecioUnitario * $cantidad) * $sign, 2);

        if ($importeTotal === 0.0 && $sign !== 0) {
            $importeTotal = round($valorVenta + $igv, 2);
        }

        return [
            'document_key' => $document::class.':'.$document->id,
            'fecha_emision' => $fechaEmision->format('d/m/Y'),
            'fecha_emision_raw' => $fechaEmision->format('Y-m-d H:i:s'),
            'tipo_doc' => $document->tipoDoc,
            'tipo_doc_sunat' => $this->sunatNumericCode($document->tipoDoc),
            'serie' => $document->serie,
            'numero' => $document->correlativo,
            'cliente_tipo_doc' => $document->client?->type_code,
            'cliente_numero' => $document->client?->code,
            'cliente_nombre' => $anulado ? 'ANULADA' : $document->client?->name,
            'articulo' => $anulado ? '' : $descripcion,
            'cantidad' => $anulado ? 0 : $cantidad,
            'exportacion' => $tipoAfectacion === '40' ? $valorVenta : 0,
            'base_gravada' => $tipoAfectacion === '10' ? $valorVenta : 0,
            'exonerada' => $tipoAfectacion === '20' ? $valorVenta : 0,
            'inafecta' => $tipoAfectacion === '30' ? $valorVenta : 0,
            'isc' => 0,
            'igv' => in_array($tipoAfectacion, ['10', '20', '30', '40'], true) ? $igv : 0,
            'otros_tributos' => 0,
            'importe_total' => $anulado ? 0 : $importeTotal,
            'tipo_cambio' => '1.000',
            'ref_fecha' => $reference['fecha'] ?? '',
            'ref_tipo' => $reference['tipo'] ?? '',
            'ref_serie' => $reference['serie'] ?? '',
            'ref_numero' => $reference['numero'] ?? '',
            'fecha_proceso' => $fechaProceso->format('d/m/Y'),
            'forma_pago' => $formaPago,
            'codigo_estado_sunat' => $document->cdr_code ?? '',
            'descripcion_estado_sunat' => $this->estadoSunat($document, $anulado),
        ];
    }

    /**
     * @return array{fecha: string, tipo: string, serie: string, numero: string}
     */
    private function referenceData(Note $note): array
    {
        $parts = explode('-', (string) $note->numDocfectado, 2);

        return [
            'fecha' => '',
            'tipo' => $this->sunatNumericCode($note->tipoDocAfectado),
            'serie' => $parts[0],
            'numero' => $parts[1] ?? '',
        ];
    }

    private function estadoSunat(Invoice|Note $document, bool $anulado): string
    {
        if ($document->cdr_description) {
            return $document->cdr_description;
        }

        if ($document->errorMessage) {
            return $document->errorMessage;
        }

        if ($anulado) {
            return 'Anulado';
        }

        if ($document->cdr_code === '0') {
            return 'Aceptado';
        }

        return $document->cdr_code ? 'Observado' : 'Pendiente';
    }

    private function sunatNumericCode(?string $code): string
    {
        $numeric = ltrim((string) $code, '0');

        return $numeric === '' ? (string) $code : $numeric;
    }
}
