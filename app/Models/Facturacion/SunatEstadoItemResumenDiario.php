<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 19 (estado del ítem en el resumen diario de boletas).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatEstadoItemResumenDiario extends Model
{
    protected $table = 'sunat_19';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
