<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 10 (tipo de nota de débito).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoNotaDebito extends Model
{
    protected $table = 'sunat_10';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
