<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 08 (tipo de sistema de cálculo del ISC).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoSistemaCalculo extends Model
{
    protected $table = 'sunat_08';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
