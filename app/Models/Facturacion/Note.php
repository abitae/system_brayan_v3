<?php

namespace App\Models\Facturacion;

use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Package\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $company_id
 * @property int|null $customer_id
 * @property int|null $sucursal_id
 * @property string $ublVersion
 * @property string $tipoDoc
 * @property string $serie
 * @property string $correlativo
 * @property Carbon $fechaEmision
 * @property string $tipoDocAfectado
 * @property string $numDocfectado
 * @property string $codMotivo
 * @property string $desMotivo
 * @property string $tipoMoneda
 * @property float $mtoOperGravadas
 * @property float $mtoIGV
 * @property float $totalImpuestos
 * @property float $mtoImpVenta
 * @property string $monto_letras
 * @property array<int, string>|null $legends
 * @property string|null $xml_path
 * @property string|null $xml_hash
 * @property string|null $cdr_description
 * @property string|null $cdr_code
 * @property string|null $cdr_note
 * @property string|null $cdr_path
 * @property string|null $errorCode
 * @property string|null $errorMessage
 * @property string|null $estado
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Company|null $company
 * @property Customer|null $client
 * @property Sucursal|null $sucursal
 * @property NoteDetail[] $details
 */
#[Fillable([
    'company_id', 'customer_id', 'sucursal_id', 'ublVersion', 'tipoDoc', 'serie', 'correlativo',
    'fechaEmision', 'tipoDocAfectado', 'numDocfectado', 'codMotivo', 'desMotivo', 'tipoMoneda',
    'mtoOperGravadas', 'mtoIGV', 'totalImpuestos', 'mtoImpVenta', 'monto_letras', 'legends',
    'xml_path', 'xml_hash', 'cdr_description', 'cdr_code', 'cdr_note', 'cdr_path', 'errorCode',
    'errorMessage', 'estado',
])]
class Note extends Model
{
    protected function casts(): array
    {
        return [
            'fechaEmision' => 'date',
            'legends' => 'array',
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
     * @return BelongsTo<Customer, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * @return HasMany<NoteDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(NoteDetail::class);
    }
}
