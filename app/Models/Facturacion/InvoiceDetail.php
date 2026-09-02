<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invoice_id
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
 * @property Invoice $invoice
 */
#[Fillable([
    'invoice_id', 'tipAfeIgv', 'codProducto', 'unidad', 'descripcion', 'cantidad',
    'mtoValorUnitario', 'mtoValorVenta', 'mtoBaseIgv', 'porcentajeIgv', 'igv',
    'totalImpuestos', 'mtoPrecioUnitario',
])]
class InvoiceDetail extends Model
{
    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
