<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 21 (documento relacionado a la guía de remisión).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatDocumentoRelacionadoGuiaRemision extends Model
{
    protected $table = 'sunat_21';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
