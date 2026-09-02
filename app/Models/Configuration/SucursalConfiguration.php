<?php

namespace App\Models\Configuration;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sucursal_id
 * @property int $sucursal_destino_id
 * @property int $vehiculo_id
 * @property int $transportista_id
 * @property Carbon $date_config
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Sucursal $sucursal
 * @property Sucursal $destino
 * @property Vehiculo $vehiculo
 * @property Transportista $transportista
 */
#[Fillable(['sucursal_id', 'sucursal_destino_id', 'vehiculo_id', 'transportista_id', 'date_config', 'isActive'])]
class SucursalConfiguration extends Model
{
    protected function casts(): array
    {
        return [
            'date_config' => 'date',
            'isActive' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function destino(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_destino_id');
    }

    /**
     * @return BelongsTo<Vehiculo, $this>
     */
    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    /**
     * @return BelongsTo<Transportista, $this>
     */
    public function transportista(): BelongsTo
    {
        return $this->belongsTo(Transportista::class);
    }
}
