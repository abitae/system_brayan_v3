<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 56 (tipo de servicio público).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoServicioPublico extends Model
{
    protected $table = 'sunat_56';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
