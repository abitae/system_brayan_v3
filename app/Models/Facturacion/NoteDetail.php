<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $note_id
 * @property string $tipAfeIgv
 * @property string $codProducto
 * @property string $unidad
 * @property string $descripcion
 * @property float $cantidad
 * @property float $mtoValorUnitario
 * @property float $mtoValorVenta
 * @property float $mtoBaseIgv
 * @property float $porcentajeIgv
 * @property float $igv
 * @property float $totalImpuestos
 * @property float $mtoPrecioUnitario
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Note $note
 */
#[Fillable([
    'note_id', 'codProducto', 'unidad', 'cantidad', 'descripcion', 'mtoBaseIgv', 'porcentajeIgv',
    'igv', 'tipAfeIgv', 'totalImpuestos', 'mtoValorVenta', 'mtoValorUnitario', 'mtoPrecioUnitario',
])]
class NoteDetail extends Model
{
    /**
     * @return BelongsTo<Note, $this>
     */
    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }
}
