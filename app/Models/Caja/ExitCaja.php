<?php

namespace App\Models\Caja;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $caja_id
 * @property float $monto_exit
 * @property string $description
 * @property string|null $metodo_pago
 * @property string|null $tipo_exit
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Caja $caja
 */
#[Fillable(['caja_id', 'monto_exit', 'description', 'metodo_pago', 'tipo_exit'])]
class ExitCaja extends Model
{
    /**
     * @return BelongsTo<Caja, $this>
     */
    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }
}
