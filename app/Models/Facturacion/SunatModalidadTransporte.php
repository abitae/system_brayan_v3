<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 18 (modalidad de transporte).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatModalidadTransporte extends Model
{
    protected $table = 'sunat_18';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
