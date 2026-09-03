<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 27 (indicador de primera vivienda).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatIndicadorPrimeraVivienda extends Model
{
    protected $table = 'sunat_27';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
