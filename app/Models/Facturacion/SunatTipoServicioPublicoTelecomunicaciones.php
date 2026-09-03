<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 57 (tipo de servicio público de telecomunicaciones).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoServicioPublicoTelecomunicaciones extends Model
{
    protected $table = 'sunat_57';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
