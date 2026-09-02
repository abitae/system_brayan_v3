<?php

namespace App\Models\Package;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $encomienda_id
 * @property float $cantidad
 * @property string $und_medida
 * @property string $description
 * @property string $peso
 * @property float $amount
 * @property float $sub_total
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Encomienda $encomienda
 */
#[Fillable(['encomienda_id', 'cantidad', 'und_medida', 'description', 'peso', 'amount', 'sub_total'])]
class Paquete extends Model
{
    /**
     * @return BelongsTo<Encomienda, $this>
     */
    public function encomienda(): BelongsTo
    {
        return $this->belongsTo(Encomienda::class);
    }
}
