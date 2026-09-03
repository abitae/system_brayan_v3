<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 60 (tipo de dirección).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoDireccion extends Model
{
    protected $table = 'sunat_60';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
