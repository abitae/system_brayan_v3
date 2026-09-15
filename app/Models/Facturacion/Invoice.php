<?php

namespace App\Models\Facturacion;

use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $encomienda_id
 * @property int|null $sucursal_id
 * @property int $company_id
 * @property int $client_id
 * @property string $tipoDoc
 * @property string $tipoOperacion
 * @property string $serie
 * @property string $correlativo
 * @property string $fechaEmision
 * @property string $formaPago_moneda
 * @property string $formaPago_tipo
 * @property Carbon|null $fecha_vencimiento
 * @property string $tipoMoneda
 * @property float $mtoOperGravadas
 * @property float $mtoIGV
 * @property float $totalImpuestos
 * @property float $valorVenta
 * @property float $subTotal
 * @property float $mtoImpVenta
 * @property string $monto_letras
 * @property string|null $codBienDetraccion
 * @property string|null $codMedioPago
 * @property string|null $ctaBanco
 * @property float|null $setPercent
 * @property float|null $setMount
 * @property string|null $observacion
 * @property array<int, string>|null $legends
 * @property string|null $note_reference
 * @property string|null $xml_path
 * @property string|null $xml_hash
 * @property string|null $cdr_description
 * @property string|null $cdr_code
 * @property string|null $cdr_note
 * @property string|null $cdr_path
 * @property string|null $errorCode
 * @property string|null $errorMessage
 * @property string|null $docAdjunto_type
 * @property string|null $docAdjunto
 * @property string|null $estado
 * @property string|null $baja_ticket
 * @property string|null $baja_cdr_path
 * @property string|null $baja_motivo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Company $company
 * @property Sucursal|null $sucursal
 * @property Encomienda|null $encomienda
 * @property Customer $client
 * @property InvoiceDetail[] $details
 */
#[Fillable([
    'encomienda_id', 'sucursal_id', 'company_id', 'client_id', 'tipoDoc', 'tipoOperacion',
    'serie', 'correlativo', 'fechaEmision', 'formaPago_moneda', 'formaPago_tipo', 'fecha_vencimiento', 'tipoMoneda',
    'mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'valorVenta', 'subTotal', 'mtoImpVenta',
    'monto_letras', 'codBienDetraccion', 'codMedioPago', 'ctaBanco', 'setPercent', 'setMount',
    'observacion', 'legends', 'note_reference', 'xml_path', 'xml_hash', 'cdr_description',
    'cdr_code', 'cdr_note', 'cdr_path', 'errorCode', 'errorMessage', 'docAdjunto', 'docAdjunto_type',
    'estado', 'baja_ticket', 'baja_cdr_path', 'baja_motivo',
])]
class Invoice extends Model
{
    protected function casts(): array
    {
        return [
            'legends' => 'array',
            'fecha_vencimiento' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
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
     * @return HasMany<InvoiceDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(InvoiceDetail::class);
    }
}
