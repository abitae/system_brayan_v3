<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 55 (identificación del concepto tributario).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatIdentificacionConceptoTributario extends Model
{
    protected $table = 'sunat_55';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
