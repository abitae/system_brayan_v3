<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 12 (documento relacionado tributario).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatDocumentoRelacionadoTributario extends Model
{
    protected $table = 'sunat_12';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
