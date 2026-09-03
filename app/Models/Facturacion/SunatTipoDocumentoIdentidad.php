<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 06 (tipo de documento de identidad).
 *
 * @property string $codigo
 * @property string $descripcion
 * @property string $sigla
 */
class SunatTipoDocumentoIdentidad extends Model
{
    protected $table = 'sunat_06';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
