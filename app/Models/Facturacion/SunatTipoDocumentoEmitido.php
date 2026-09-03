<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 01 (tipo de documento emitido).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoDocumentoEmitido extends Model
{
    protected $table = 'sunat_01';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
