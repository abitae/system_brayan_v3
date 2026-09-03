<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 20 (motivo de traslado).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatMotivoTraslado extends Model
{
    protected $table = 'sunat_20';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
