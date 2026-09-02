<?php

namespace App\Models\Facturacion;

use App\Models\Configuration\Company;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $encomienda_id
 * @property string $tipoDoc
 * @property string $tipoOperacion
 * @property string $serie
 * @property string $correlativo
 * @property string $fechaEmision
 * @property string $formaPago_moneda
 * @property string $formaPago_tipo
 * @property string $tipoMoneda
 * @property int $company_id
 * @property int $client_id
 * @property float $mtoOperGravadas
 * @property float $mtoIGV
 * @property float $totalImpuestos
 * @property float $valorVenta
 * @property float $subTotal
 * @property float $mtoImpVenta
 * @property float|null $monto_descuento
 * @property string|null $motivo_descuento
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Company $company
 * @property Encomienda $encomienda
 * @property Customer $client
 * @property TicketDetail[] $details
 */
#[Fillable([
    'encomienda_id', 'tipoDoc', 'tipoOperacion', 'serie', 'correlativo', 'fechaEmision',
    'formaPago_moneda', 'formaPago_tipo', 'tipoMoneda', 'company_id', 'client_id',
    'mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'valorVenta', 'subTotal', 'mtoImpVenta',
    'monto_descuento', 'motivo_descuento',
])]
class Ticket extends Model
{
    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Encomienda, $this>
     */
    public function encomienda(): BelongsTo
    {
        return $this->belongsTo(Encomienda::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<TicketDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(TicketDetail::class);
    }
}
