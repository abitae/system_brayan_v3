<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 52 (leyendas).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatLeyenda extends Model
{
    protected $table = 'sunat_52';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
