<?php

namespace App\Http\Controllers;

use App\Models\Package\Encomienda;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * RF-DSH-01 a 06: KPIs y gráficos de encomiendas, restringidos a la sucursal
 * del usuario (salvo SuperAdmin/Administrador, que ven todas las sucursales).
 */
class DashboardController extends Controller
{
    private const ESTADOS = ['REGISTRADO', 'ENVIADO', 'RECIBIDO', 'ENTREGADO', 'RETORNADO'];

    private const METODOS_PAGO = ['Efectivo', 'Yape', 'Transferencia', 'Deposito'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);
        $sucursalId = $user->sucursal_id;

        $periodo = in_array($request->query('periodo'), ['anio', 'mes', 'dia'], true)
            ? (string) $request->query('periodo')
            : 'mes';

        [$defaultDesde, $defaultHasta] = $this->defaultRange($periodo);
        $desde = CarbonImmutable::parse((string) $request->query('desde', $defaultDesde->toDateString()));
        $hasta = CarbonImmutable::parse((string) $request->query('hasta', $defaultHasta->toDateString()));

        if ($desde->greaterThan($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $query = Encomienda::query();

        if ($isGlobalAdmin) {
            // Sin restricción de sucursal.
        } elseif ($sucursalId) {
            $query->where('sucursal_id', $sucursalId);
        } else {
            $query->whereRaw('1 = 0');
        }

        $encomiendas = $query
            ->whereBetween('fecha_creacion', [$desde->startOfDay(), $hasta->endOfDay()])
            ->get(['id', 'monto', 'estado_encomienda', 'tipo_pago', 'metodo_pago', 'fecha_creacion']);

        return Inertia::render('dashboard', [
            'kpis' => [
                'total' => $encomiendas->count(),
                'monto' => round((float) $encomiendas->sum('monto'), 2),
                'entregadas' => $encomiendas->where('estado_encomienda', 'ENTREGADO')->count(),
                'en_proceso' => $encomiendas->whereNotIn('estado_encomienda', ['ENTREGADO', 'RETORNADO'])->count(),
            ],
            'evolucion' => $this->buildSerie($encomiendas, $periodo, $desde, $hasta),
            'tipoPago' => $this->buildTipoPago($encomiendas),
            'porEstado' => $this->buildPorEstado($encomiendas),
            'porMetodoPago' => $this->buildPorMetodoPago($encomiendas),
            'filters' => [
                'periodo' => $periodo,
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
            'sucursalNombre' => $user->sucursal?->name,
            'isGlobalAdmin' => $isGlobalAdmin,
        ]);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function defaultRange(string $periodo): array
    {
        $now = CarbonImmutable::now();

        return match ($periodo) {
            'anio' => [$now->startOfYear(), $now->endOfYear()],
            'dia' => [$now->startOfDay(), $now->endOfDay()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };
    }

    /**
     * @param  Collection<int, Encomienda>  $encomiendas
     * @return array<int, array{label: string, monto: float}>
     */
    private function buildSerie(Collection $encomiendas, string $periodo, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        if ($periodo === 'dia') {
            $buckets = array_fill(0, 24, 0.0);
            foreach ($encomiendas as $encomienda) {
                $hora = (int) $encomienda->fecha_creacion?->format('G');
                $buckets[$hora] += (float) $encomienda->monto;
            }

            return collect($buckets)
                ->map(fn (float $monto, int $hora) => ['label' => sprintf('%02d:00', $hora), 'monto' => round($monto, 2)])
                ->values()->all();
        }

        if ($periodo === 'anio') {
            $labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $buckets = array_fill(1, 12, 0.0);
            foreach ($encomiendas as $encomienda) {
                $mes = (int) $encomienda->fecha_creacion?->format('n');
                $buckets[$mes] = ($buckets[$mes] ?? 0.0) + (float) $encomienda->monto;
            }

            return collect(array_values($buckets))
                ->map(fn (float $monto, int $i) => ['label' => $labels[$i], 'monto' => round($monto, 2)])
                ->values()->all();
        }

        $buckets = [];
        $cursor = $desde->startOfDay();
        while ($cursor->lessThanOrEqualTo($hasta)) {
            $buckets[$cursor->toDateString()] = 0.0;
            $cursor = $cursor->addDay();
        }

        foreach ($encomiendas as $encomienda) {
            $key = $encomienda->fecha_creacion?->toDateString();
            if ($key !== null && array_key_exists($key, $buckets)) {
                $buckets[$key] += (float) $encomienda->monto;
            }
        }

        return collect($buckets)
            ->map(fn (float $monto, string $fecha) => ['label' => CarbonImmutable::parse($fecha)->format('d/m'), 'monto' => round($monto, 2)])
            ->values()->all();
    }

    /**
     * @param  Collection<int, Encomienda>  $encomiendas
     * @return array<int, array{label: string, monto: float}>
     */
    private function buildTipoPago(Collection $encomiendas): array
    {
        $labels = ['Contado' => 'Contado', 'Credito' => 'Crédito'];

        return collect($labels)->map(fn (string $label, string $tipo) => [
            'label' => $label,
            'monto' => round((float) $encomiendas->where('tipo_pago', $tipo)->sum('monto'), 2),
        ])->values()->all();
    }

    /**
     * @param  Collection<int, Encomienda>  $encomiendas
     * @return array<int, array{estado: string, total: int}>
     */
    private function buildPorEstado(Collection $encomiendas): array
    {
        return collect(self::ESTADOS)->map(fn (string $estado) => [
            'estado' => $estado,
            'total' => $encomiendas->where('estado_encomienda', $estado)->count(),
        ])->values()->all();
    }

    /**
     * @param  Collection<int, Encomienda>  $encomiendas
     * @return array<int, array{metodo: string, monto: float}>
     */
    private function buildPorMetodoPago(Collection $encomiendas): array
    {
        return collect(self::METODOS_PAGO)->map(fn (string $metodo) => [
            'metodo' => $metodo,
            'monto' => round((float) $encomiendas->where('metodo_pago', $metodo)->sum('monto'), 2),
        ])->values()->all();
    }
}
