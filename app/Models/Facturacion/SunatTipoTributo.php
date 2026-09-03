<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 05 (tipo de tributo / otros).
 *
 * @property string $codigo
 * @property string $descripcion
 * @property string $codigo_internacional
 * @property string $nombre
 */
class SunatTipoTributo extends Model
{
    protected $table = 'sunat_05';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
