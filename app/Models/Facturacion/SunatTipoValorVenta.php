<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 11 (tipo de valor de venta / referencia).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoValorVenta extends Model
{
    protected $table = 'sunat_11';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
