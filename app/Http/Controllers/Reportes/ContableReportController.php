<?php

namespace App\Http\Controllers\Reportes;

use App\Exports\ReportContableExport;
use App\Http\Controllers\Controller;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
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
 * RF-REP-02: registro cronológico unificado de comprobantes (Invoice) y notas
 * de crédito (Note), con signo (la nota resta) y totales agregados excluyendo
 * anulados. Enlaza a /facturacion/anulaciones (Fase 7) para dar de baja.
 */
class ContableReportController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);
        $sucursalId = $isGlobalAdmin
            ? (string) $request->query('sucursal_id', '')
            : (string) ($user->sucursal_id ?? '');

        $desde = (string) $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = (string) $request->query('hasta', now()->endOfMonth()->toDateString());
        $search = (string) $request->query('search', '');
        $tipoDoc = (string) $request->query('tipo_doc', '');
        $estadoSunat = (string) $request->query('estado_sunat', '');

        $registros = $this->buildRegistros($isGlobalAdmin, $sucursalId, $desde, $hasta, $search, $tipoDoc, $estadoSunat);

        $page = max(1, (int) $request->query('page', 1));
        $items = $registros->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $registros->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'pageName' => 'page', 'query' => $request->query()],
        );

        $activos = $registros->filter(fn (array $row) => $row['estado'] !== 'ANULADO');

        return Inertia::render('reportes/contable/index', [
            'registros' => $paginator,
            'totales' => [
                'documentos' => $activos->count(),
                'base' => round($activos->sum(fn (array $r) => $r['base'] * $r['factor']), 2),
                'igv' => round($activos->sum(fn (array $r) => $r['igv'] * $r['factor']), 2),
                'ventas' => round($activos->sum(fn (array $r) => $r['total'] * $r['factor']), 2),
            ],
            'sucursales' => $isGlobalAdmin
                ? Sucursal::query()->where('isActive', true)->orderBy('name')->get(['id', 'name', 'code'])
                : [],
            'isGlobalAdmin' => $isGlobalAdmin,
            'filters' => [
                'sucursal_id' => $sucursalId,
                'desde' => $desde,
                'hasta' => $hasta,
                'search' => $search,
                'tipo_doc' => $tipoDoc,
                'estado_sunat' => $estadoSunat,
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

        $desde = (string) $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = (string) $request->query('hasta', now()->endOfMonth()->toDateString());
        $search = (string) $request->query('search', '');
        $tipoDoc = (string) $request->query('tipo_doc', '');
        $estadoSunat = (string) $request->query('estado_sunat', '');

        $registros = $this->buildRegistros($isGlobalAdmin, $sucursalId, $desde, $hasta, $search, $tipoDoc, $estadoSunat);
        $activos = $registros->filter(fn (array $row) => $row['estado'] !== 'ANULADO');

        return Excel::download(
            new ReportContableExport(
                $registros->values()->all(),
                round($activos->sum(fn (array $r) => $r['base'] * $r['factor']), 2),
                round($activos->sum(fn (array $r) => $r['igv'] * $r['factor']), 2),
                round($activos->sum(fn (array $r) => $r['total'] * $r['factor']), 2),
            ),
            'reporte-contable-'.now()->format('Ymd_His').'.xlsx',
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRegistros(
        bool $isGlobalAdmin,
        string $sucursalId,
        string $desde,
        string $hasta,
        string $search,
        string $tipoDoc,
        string $estadoSunat,
    ): Collection {
        $registros = collect();

        if ($tipoDoc === '' || in_array($tipoDoc, ['01', '03'], true)) {
            $invoicesQuery = Invoice::query()->with(['client', 'sucursal', 'encomienda']);
            $this->applyScope($invoicesQuery, $isGlobalAdmin, $sucursalId);

            $invoicesQuery
                ->whereBetween('fechaEmision', ["{$desde} 00:00:00", "{$hasta} 23:59:59"])
                ->when($tipoDoc !== '', fn ($q) => $q->where('tipoDoc', $tipoDoc))
                ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                }));
            $this->applyEstadoSunat($invoicesQuery, $estadoSunat);

            $registros = $registros->concat($invoicesQuery->get()->map(fn (Invoice $invoice) => $this->mapInvoice($invoice)));
        }

        if ($tipoDoc === '' || $tipoDoc === '07') {
            $notesQuery = Note::query()->with(['client', 'sucursal']);
            $this->applyScope($notesQuery, $isGlobalAdmin, $sucursalId);

            $notesQuery
                ->whereBetween('fechaEmision', [$desde, $hasta])
                ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhere('numDocfectado', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                }));
            $this->applyEstadoSunat($notesQuery, $estadoSunat);

            $registros = $registros->concat($notesQuery->get()->map(fn (Note $note) => $this->mapNote($note)));
        }

        return $registros->sortByDesc('fecha_emision_raw')->values();
    }

    /**
     * @template TModel of Invoice|Note
     *
     * @param  Builder<TModel>  $query
     */
    private function applyScope(Builder $query, bool $isGlobalAdmin, string $sucursalId): void
    {
        if ($sucursalId !== '') {
            $query->where('sucursal_id', (int) $sucursalId);
        } elseif (! $isGlobalAdmin) {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * @template TModel of Invoice|Note
     *
     * @param  Builder<TModel>  $query
     */
    private function applyEstadoSunat(Builder $query, string $estadoSunat): void
    {
        if ($estadoSunat === 'aceptado') {
            $query->where('cdr_code', '0')
                ->where(fn (Builder $q) => $q->whereNull('estado')->orWhere('estado', '!=', 'ANULADO'));

            return;
        }

        match ($estadoSunat) {
            'pendiente' => $query->whereNull('cdr_code')->whereNull('errorCode'),
            'error' => $query->whereNotNull('errorCode'),
            'anulado' => $query->where('estado', 'ANULADO'),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function mapInvoice(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'origen' => 'invoice',
            'tipo_doc' => $invoice->tipoDoc,
            'tipo_label' => $this->tipoDocumentoLabel($invoice->tipoDoc),
            'numero' => "{$invoice->serie}-{$invoice->correlativo}",
            'fecha_emision' => Carbon::parse($invoice->fechaEmision)->format('d/m/Y'),
            'fecha_emision_raw' => Carbon::parse($invoice->fechaEmision)->format('Y-m-d H:i:s'),
            'cliente_doc' => $invoice->client->code,
            'cliente_nombre' => $invoice->client->name,
            'encomienda_code' => $invoice->encomienda?->code,
            'sucursal' => $invoice->sucursal?->code,
            'forma_pago' => $invoice->formaPago_tipo,
            'base' => (float) $invoice->mtoOperGravadas,
            'igv' => (float) $invoice->mtoIGV,
            'total' => (float) $invoice->mtoImpVenta,
            'estado' => $invoice->estado,
            'factor' => $invoice->estado === 'ANULADO' ? 0 : 1,
            'estado_sunat' => $this->estadoSunatLabel($invoice->cdr_code, $invoice->errorCode, $invoice->estado),
            'puede_anular' => $invoice->cdr_code === '0' && $invoice->estado !== 'ANULADO',
            'cdr_code' => $invoice->cdr_code,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapNote(Note $note): array
    {
        return [
            'id' => $note->id,
            'origen' => 'note',
            'tipo_doc' => $note->tipoDoc,
            'tipo_label' => $this->tipoDocumentoLabel($note->tipoDoc),
            'numero' => "{$note->serie}-{$note->correlativo}",
            'fecha_emision' => Carbon::parse($note->fechaEmision)->format('d/m/Y'),
            'fecha_emision_raw' => Carbon::parse($note->fechaEmision)->format('Y-m-d H:i:s'),
            'cliente_doc' => $note->client?->code,
            'cliente_nombre' => $note->client?->name,
            'encomienda_code' => null,
            'sucursal' => $note->sucursal?->code,
            'forma_pago' => $note->numDocfectado ? "Doc. {$note->numDocfectado}" : '-',
            'base' => (float) $note->mtoOperGravadas,
            'igv' => (float) $note->mtoIGV,
            'total' => (float) $note->mtoImpVenta,
            'estado' => null,
            'factor' => -1,
            'estado_sunat' => $this->estadoSunatLabel($note->cdr_code, $note->errorCode),
            'puede_anular' => false,
            'cdr_code' => $note->cdr_code,
        ];
    }

    private function tipoDocumentoLabel(string $tipoDoc): string
    {
        return match ($tipoDoc) {
            '01' => 'Factura',
            '03' => 'Boleta',
            '07' => 'Nota de crédito',
            '08' => 'Nota de débito',
            default => $tipoDoc,
        };
    }

    private function estadoSunatLabel(?string $cdrCode, ?string $errorCode, ?string $estado = null): string
    {
        if ($estado === 'ANULADO') {
            return 'Anulado';
        }

        if ($errorCode) {
            return 'Error';
        }

        if ($cdrCode === '0') {
            return 'Aceptado';
        }

        if ($cdrCode) {
            return 'Observado';
        }

        return 'Pendiente';
    }
}
