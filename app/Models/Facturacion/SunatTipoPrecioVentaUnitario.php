<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 16 (tipo de precio de venta unitario).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoPrecioVentaUnitario extends Model
{
    protected $table = 'sunat_16';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
