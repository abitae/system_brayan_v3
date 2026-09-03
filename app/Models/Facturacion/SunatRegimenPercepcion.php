<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 22 (régimen de percepciones).
 *
 * @property string $codigo
 * @property string $descripcion
 * @property string $porcentaje
 */
class SunatRegimenPercepcion extends Model
{
    protected $table = 'sunat_22';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
