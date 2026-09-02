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
 * @property string $serie
 * @property string $correlativo
 * @property string $fechaEmision
 * @property int $company_id
 * @property int $flete_id
 * @property int $remitente_id
 * @property int $destinatario_id
 * @property string $codTraslado
 * @property string $modTraslado
 * @property array<int, mixed>|null $docsTraslado
 * @property string|null $fecTraslado
 * @property string|null $pesoTotal
 * @property string|null $undPesoTotal
 * @property string|null $llegada_ubigueo
 * @property string|null $llegada_direccion
 * @property string|null $partida_ubigueo
 * @property string|null $partida_direccion
 * @property string|null $chofer_tipoDoc
 * @property string|null $chofer_nroDoc
 * @property string|null $chofer_licencia
 * @property string|null $chofer_nombres
 * @property string|null $chofer_apellidos
 * @property string|null $vehiculo_placa
 * @property string|null $xml_path
 * @property string|null $xml_hash
 * @property string|null $cdr_description
 * @property string|null $cdr_code
 * @property string|null $cdr_note
 * @property string|null $cdr_path
 * @property float|null $mtoIGV
 * @property float|null $valorVenta
 * @property float|null $mtoImpVenta
 * @property string $monto_letras
 * @property float|null $setPercent
 * @property float|null $setMount
 * @property string|null $errorCode
 * @property string|null $errorMessage
 * @property string|null $ticket
 * @property string|null $estado
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Company $company
 * @property Customer $flete
 * @property Customer $remitente
 * @property Customer $destinatario
 * @property Encomienda $encomienda
 * @property DespatcheDetail[] $details
 */
#[Fillable([
    'encomienda_id', 'tipoDoc', 'serie', 'correlativo', 'fechaEmision', 'company_id', 'flete_id',
    'remitente_id', 'destinatario_id', 'codTraslado', 'modTraslado', 'docsTraslado', 'fecTraslado',
    'pesoTotal', 'undPesoTotal', 'llegada_ubigueo', 'llegada_direccion', 'partida_ubigueo',
    'partida_direccion', 'chofer_tipoDoc', 'chofer_nroDoc', 'chofer_licencia', 'chofer_nombres',
    'chofer_apellidos', 'vehiculo_placa', 'xml_path', 'xml_hash', 'cdr_description', 'cdr_code',
    'cdr_note', 'cdr_path', 'mtoIGV', 'valorVenta', 'mtoImpVenta', 'monto_letras', 'setPercent',
    'setMount', 'errorCode', 'errorMessage', 'ticket', 'estado',
])]
class Despatche extends Model
{
    protected function casts(): array
    {
        return [
            'docsTraslado' => 'array',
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
    public function flete(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'flete_id', 'id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function remitente(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'remitente_id', 'id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'destinatario_id', 'id');
    }

    /**
     * @return HasMany<DespatcheDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(DespatcheDetail::class);
    }

    /**
     * @return BelongsTo<Encomienda, $this>
     */
    public function encomienda(): BelongsTo
    {
        return $this->belongsTo(Encomienda::class);
    }
}
