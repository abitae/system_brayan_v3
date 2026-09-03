<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 24 (tarifa de servicios públicos). Clave primaria natural: codigo_de_tarifa.
 *
 * @property string $codigo_de_tarifa
 * @property string $codigo
 * @property string $servicio_aplicable
 */
class SunatTarifaServicioPublico extends Model
{
    protected $table = 'sunat_24';

    protected $primaryKey = 'codigo_de_tarifa';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
