<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 59 (medios de pago).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatMedioPago extends Model
{
    protected $table = 'sunat_59';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
