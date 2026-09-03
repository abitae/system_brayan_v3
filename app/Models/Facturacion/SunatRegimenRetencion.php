<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 23 (régimen de retenciones).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatRegimenRetencion extends Model
{
    protected $table = 'sunat_23';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
