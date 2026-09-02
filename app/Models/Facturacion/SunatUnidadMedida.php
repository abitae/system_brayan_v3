<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 03 (unidades de medida), sembrado en la Fase 1.
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatUnidadMedida extends Model
{
    protected $table = 'sunat_03';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
