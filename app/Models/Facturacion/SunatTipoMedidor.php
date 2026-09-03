<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 58 (tipo de medidor).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoMedidor extends Model
{
    protected $table = 'sunat_58';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
