<?php

namespace App\Models\Package;

use App\Models\Configuration\Sucursal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sucursal_id
 * @property int $sucursal_destino_id
 * @property array<int, int> $ids
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Sucursal $sucursal
 * @property Sucursal $destino
 */
#[Fillable(['sucursal_id', 'sucursal_destino_id', 'ids'])]
class Manifiesto extends Model
{
    protected function casts(): array
    {
        return [
            'ids' => 'array',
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
}
