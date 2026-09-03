<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 07 (tipo de afectación del IGV/IVAP).
 *
 * @property string $codigo
 * @property string $descripcion
 * @property string $codigo_de_tributo
 */
class SunatTipoAfectacion extends Model
{
    protected $table = 'sunat_07';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
