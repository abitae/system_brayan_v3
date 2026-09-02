<?php

namespace App\Services;

use App\Models\Caja\Caja;
use App\Models\Caja\EntryCaja;
use App\Models\Caja\ExitCaja;
use App\Models\User;

class CajaService
{
    public const EFECTIVO = 'Efectivo';

    /**
     * @var array<int, string>
     */
    public const METODOS_PAGO = ['Efectivo', 'Yape', 'Transferencia', 'Deposito'];

    /**
     * @var array<int, string>
     */
    public const TIPOS_INGRESO = ['Devolucion', 'Efectivo', 'Ticket', 'Otros'];

    /**
     * @var array<int, string>
     */
    public const TIPOS_EGRESO = ['Devolucion', 'Efectivo', 'Ticket', 'Otros'];

    public function activeFor(User $user): ?Caja
    {
        return Caja::query()
            ->where('user_id', $user->id)
            ->where('isActive', true)
            ->latest()
            ->first();
    }

    /**
     * Registra un ingreso en la caja indicada. Firma reutilizable por otros
     * módulos (Encomiendas, Facturación) para registrar cobros automáticos.
     */
    public function entry(Caja $caja, float $monto, string $description, string $metodoPago, ?string $tipo = null): EntryCaja
    {
        return $caja->entries()->create([
            'monto_entry' => $monto,
            'description' => $description,
            'metodo_pago' => $metodoPago,
            'tipo_entry' => $tipo,
        ]);
    }

    /**
     * Registra un egreso en la caja indicada. Firma reutilizable por otros
     * módulos (Encomiendas, Facturación) para registrar descuentos/devoluciones.
     */
    public function exit(Caja $caja, float $monto, string $description, ?string $metodoPago = null, ?string $tipo = null): ExitCaja
    {
        return $caja->exits()->create([
            'monto_exit' => $monto,
            'description' => $description,
            'metodo_pago' => $metodoPago,
            'tipo_exit' => $tipo,
        ]);
    }

    /**
     * @return array{apertura: float, ingresos_total: float, egresos_total: float, saldo_efectivo: float, ingresos_efectivo: float, ingresos_otros: float, egresos_efectivo: float, egresos_otros: float, movimientos: int}
     */
    public function stats(Caja $caja): array
    {
        $caja->loadMissing(['entries', 'exits']);

        $ingresosEfectivo = (float) $caja->entries->where('metodo_pago', self::EFECTIVO)->sum('monto_entry');
        $ingresosOtros = (float) $caja->entries->where('metodo_pago', '!=', self::EFECTIVO)->sum('monto_entry');
        $egresosEfectivo = (float) $caja->exits->where('metodo_pago', self::EFECTIVO)->sum('monto_exit');
        $egresosOtros = (float) $caja->exits->where('metodo_pago', '!=', self::EFECTIVO)->sum('monto_exit');

        return [
            'apertura' => (float) $caja->monto_apertura,
            'ingresos_total' => (float) $caja->entries->sum('monto_entry'),
            'egresos_total' => (float) $caja->exits->sum('monto_exit'),
            'saldo_efectivo' => round((float) $caja->monto_apertura + $ingresosEfectivo - $egresosEfectivo, 2),
            'ingresos_efectivo' => $ingresosEfectivo,
            'ingresos_otros' => $ingresosOtros,
            'egresos_efectivo' => $egresosEfectivo,
            'egresos_otros' => $egresosOtros,
            'movimientos' => $caja->entries->count() + $caja->exits->count(),
        ];
    }

    public function expectedClosingAmount(Caja $caja): float
    {
        return $this->stats($caja)['saldo_efectivo'];
    }
}
