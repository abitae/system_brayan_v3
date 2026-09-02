<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ticket_id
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
 * @property Ticket $ticket
 */
#[Fillable([
    'ticket_id', 'tipAfeIgv', 'codProducto', 'unidad', 'descripcion', 'cantidad',
    'mtoValorUnitario', 'mtoValorVenta', 'mtoBaseIgv', 'porcentajeIgv', 'igv',
    'totalImpuestos', 'mtoPrecioUnitario',
])]
class TicketDetail extends Model
{
    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
