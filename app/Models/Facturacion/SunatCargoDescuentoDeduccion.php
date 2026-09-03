<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 53 (cargos, descuentos y deducciones).
 *
 * @property string $codigo
 * @property string $descripcion
 * @property string $nivel
 */
class SunatCargoDescuentoDeduccion extends Model
{
    protected $table = 'sunat_53';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
